<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreeFermes;
use Tests\TestCase;

class CompteTest extends TestCase
{
    use CreeFermes, RefreshDatabase;

    public function test_le_profil_est_protege_et_charge_le_telephone_depuis_django(): void
    {
        $f = $this->ferme();
        $this->configurerDjango();
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8001/api/internal/profile' => Http::response(['phone' => '+261340000000']),
        ]);

        $this->get(route('account.edit'))->assertRedirect(route('login'));

        $this->actingAs($f['agent'])->get(route('account.edit'))
            ->assertOk()
            ->assertSeeText('Mon compte')
            ->assertSee('name="phone" value="+261340000000"', false)
            ->assertSee('aria-controls="account-current-password"', false)
            ->assertSee('aria-controls="account-new-password"', false)
            ->assertSee('aria-controls="account-password-confirmation"', false)
            ->assertSeeText('agent')
            ->assertSeeText($f['e']->nom)
            ->assertSee('<dialog class="logout-dialog"', false)
            ->assertSeeText('Vous devrez vous reconnecter pour accéder à votre compte.');

        Http::assertSent(fn (Request $request): bool => $request->url() === config('services.django_auth.profile_url')
            && $request['action'] === 'read'
            && $request['external_id'] === $f['agent']->id
            && $request->hasHeader('X-Internal-Signature'));
    }

    public function test_la_page_de_compte_garde_les_champs_modifiables_si_django_n_est_pas_configure(): void
    {
        $f = $this->ferme();
        config([
            'services.django_auth.profile_url' => 'http://127.0.0.1:8001/api/internal/profile',
            'services.django_auth.secret' => '',
        ]);
        Http::preventStrayRequests();

        $response = $this->actingAs($f['agent'])->get(route('account.edit'));

        $response
            ->assertOk()
            ->assertSeeText('Vous pouvez modifier vos informations')
            ->assertSeeText($f['agent']->name)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="phone"', false)
            ->assertDontSee('disabled', false);

        $responseContent = $response->getContent();
        $this->assertTrue(str_contains($responseContent, 'placeholder="Indisponible"'));
        $this->assertTrue(str_contains($responseContent, 'name="phone" value=""'));

        Http::assertNothingSent();
    }

    public function test_la_page_de_compte_garde_les_champs_modifiables_si_django_est_indisponible(): void
    {
        $f = $this->ferme();
        $this->configurerDjango();
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8001/api/internal/profile' => Http::failedConnection(),
        ]);

        $response = $this->actingAs($f['agent'])->get(route('account.edit'));

        $response
            ->assertOk()
            ->assertSeeText('Vous pouvez modifier vos informations')
            ->assertSeeText($f['agent']->name)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="phone"', false)
            ->assertDontSee('disabled', false);

        $responseContent = $response->getContent();
        $this->assertTrue(str_contains($response->getContent(), 'placeholder="Indisponible"'));
        $this->assertTrue(str_contains($response->getContent(), 'name="phone" value=""'));

        Http::assertSent(fn (Request $request): bool => $request->url() === config('services.django_auth.profile_url'));
    }

    public function test_met_a_jour_le_profil_et_le_mot_de_passe_sans_modifier_les_droits(): void
    {
        $f = $this->ferme();
        $this->configurerDjango();
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8001/api/internal/profile' => Http::response(['external_id' => $f['agent']->id]),
        ]);

        $this->actingAs($f['agent'])->put(route('account.update'), [
            'name' => 'Nouvel Agent',
            'email' => 'nouvel.agent@example.test',
            'phone' => '+261330000000',
            'current_password' => 'password',
            'password' => 'nouveau-secret-123',
            'password_confirmation' => 'nouveau-secret-123',
            'role' => 'admin',
            'actif' => false,
            'exploitation_id' => 999,
        ])->assertRedirect(route('account.edit'))
            ->assertSessionHas('succes', 'Votre compte a été mis à jour.');

        $user = $f['agent']->fresh();
        $this->assertSame('Nouvel Agent', $user->name);
        $this->assertSame('nouvel.agent@example.test', $user->email);
        $this->assertSame('agent', $user->role);
        $this->assertTrue($user->actif);
        $this->assertSame($f['e']->id, $user->exploitation_id);
        $this->assertTrue(Hash::check('nouveau-secret-123', $user->password));

        Http::assertSent(function (Request $request) use ($f): bool {
            $payload = json_decode($request->body(), true);

            return $request->url() === config('services.django_auth.profile_url')
                && is_array($payload)
                && $payload['action'] === 'update'
                && $payload['external_id'] === $f['agent']->id
                && $payload['new_password'] === 'nouveau-secret-123'
                && ! array_key_exists('role', $payload)
                && ! array_key_exists('actif', $payload)
                && ! array_key_exists('exploitation_id', $payload);
        });
    }

    public function test_refuse_un_mot_de_passe_actuel_incorrect_sans_appeler_django(): void
    {
        $f = $this->ferme();
        $this->configurerDjango();
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8001/api/internal/profile' => Http::response(['external_id' => $f['agent']->id]),
        ]);

        $this->actingAs($f['agent'])->put(route('account.update'), [
            'name' => 'Nom inchangé',
            'email' => $f['agent']->email,
            'phone' => '',
            'current_password' => 'mauvais-mot-de-passe',
        ])->assertSessionHasErrors('current_password');

        Http::assertNothingSent();
        $this->assertSame($f['agent']->name, $f['agent']->fresh()->name);
    }

    public function test_ne_modifie_pas_le_compte_laravel_si_django_refuse_la_synchronisation(): void
    {
        $f = $this->ferme();
        $this->configurerDjango();
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8001/api/internal/profile' => Http::response(['message' => 'Unavailable'], 503),
        ]);

        $this->actingAs($f['agent'])->put(route('account.update'), [
            'name' => 'Nom non synchronisé',
            'email' => 'non-synchronise@example.test',
            'phone' => '+261330000000',
            'current_password' => 'password',
        ])->assertSessionHasErrors('account');

        $user = $f['agent']->fresh();
        $this->assertSame($f['agent']->name, $user->name);
        $this->assertSame($f['agent']->email, $user->email);
    }

    public function test_refuse_une_adresse_email_deja_utilisee_dans_laravel(): void
    {
        $f = $this->ferme();
        $otherUser = User::factory()->create([
            'exploitation_id' => $f['e']->id,
            'email' => 'autre@example.test',
        ]);
        $this->configurerDjango();
        Http::preventStrayRequests();

        $this->actingAs($f['agent'])->put(route('account.update'), [
            'name' => $f['agent']->name,
            'email' => $otherUser->email,
            'phone' => '',
            'current_password' => 'password',
        ])->assertSessionHasErrors('email');

        Http::assertNothingSent();
        $this->assertSame($f['agent']->email, $f['agent']->fresh()->email);
    }

    public function test_refuse_une_adresse_email_deja_utilisee_dans_django(): void
    {
        $f = $this->ferme();
        $this->configurerDjango();
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8001/api/internal/profile' => Http::response(['message' => 'Email already in use.'], 409),
        ]);

        $this->actingAs($f['agent'])->put(route('account.update'), [
            'name' => $f['agent']->name,
            'email' => 'deja-utilise@example.test',
            'phone' => '',
            'current_password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertSame($f['agent']->email, $f['agent']->fresh()->email);
    }

    public function test_signale_un_mot_de_passe_non_synchronise_dans_django(): void
    {
        $f = $this->ferme();
        $this->configurerDjango();
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8001/api/internal/profile' => Http::response(['message' => 'Current password confirmation failed.'], 401),
        ]);

        $this->actingAs($f['agent'])->put(route('account.update'), [
            'name' => 'Nom non synchronisé',
            'email' => $f['agent']->email,
            'phone' => '',
            'current_password' => 'password',
        ])->assertSessionHasErrors('current_password');

        $this->assertSame($f['agent']->name, $f['agent']->fresh()->name);
    }

    private function configurerDjango(): void
    {
        config([
            'services.django_auth.url' => 'http://127.0.0.1:8001/api/internal/authenticate',
            'services.django_auth.profile_url' => 'http://127.0.0.1:8001/api/internal/profile',
            'services.django_auth.secret' => 'test-internal-secret',
        ]);
    }
}
