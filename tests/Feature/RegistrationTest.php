<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\RegistrationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreeFermes;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use CreeFermes, RefreshDatabase;

    public function test_la_page_de_connexion_propose_la_creation_de_compte(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Créer un compte')
            ->assertSee(route('register'));
    }

    public function test_un_visiteur_peut_soumettre_une_demande_sans_creer_de_compte(): void
    {
        $farm = Exploitation::factory()->create();

        $this->post(route('registration.store'), [
            'name' => 'Nouveau membre',
            'email' => 'nouveau@example.test',
            'exploitation_id' => $farm->id,
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'mot-de-passe-solide',
            'role' => 'admin',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $request = RegistrationRequest::query()->where('email', 'nouveau@example.test')->firstOrFail();
        $this->assertSame($farm->id, $request->exploitation_id);
        $this->assertTrue(Hash::check('mot-de-passe-solide', $request->password));
        $this->assertDatabaseMissing('users', ['email' => 'nouveau@example.test']);
        $this->assertGuest();
    }

    public function test_la_demande_refuse_une_exploitation_inexistante(): void
    {
        $this->post(route('registration.store'), [
            'name' => 'Nouveau membre',
            'email' => 'nouveau@example.test',
            'exploitation_id' => 999,
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'mot-de-passe-solide',
        ])->assertSessionHasErrors('exploitation_id');

        $this->assertDatabaseMissing('registration_requests', ['email' => 'nouveau@example.test']);
    }

    public function test_la_demande_refuse_une_exploitation_inactive(): void
    {
        $inactiveFarm = Exploitation::factory()->create(['statut' => 'inactif']);

        $this->post(route('registration.store'), [
            'name' => 'Nouveau membre',
            'email' => 'nouveau@example.test',
            'exploitation_id' => $inactiveFarm->id,
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'mot-de-passe-solide',
        ])->assertSessionHasErrors('exploitation_id');

        $this->assertDatabaseMissing('registration_requests', ['email' => 'nouveau@example.test']);
    }

    public function test_un_administrateur_approuve_la_demande_pour_son_exploitation_comme_agent(): void
    {
        $farm = $this->ferme();
        $request = $this->demande($farm['e'], 'membre@example.test');

        $this->actingAs($farm['admin'])
            ->post(route('users.registration-requests.approve', $request))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('succes', 'Demande acceptée : le compte agent a été créé.');

        $user = User::query()->where('email', 'membre@example.test')->firstOrFail();
        $this->assertSame($farm['e']->id, $user->exploitation_id);
        $this->assertSame('agent', $user->role);
        $this->assertTrue($user->actif);
        $this->assertTrue(Hash::check('mot-de-passe-solide', $user->password));
        $this->assertDatabaseMissing('registration_requests', ['id' => $request->id]);
    }

    public function test_un_administrateur_ne_peut_pas_voir_ni_approuver_une_demande_dune_autre_exploitation(): void
    {
        $adminFarm = $this->ferme();
        $otherFarm = $this->ferme();
        $request = $this->demande($otherFarm['e'], 'autre-ferme@example.test');

        $this->actingAs($adminFarm['admin'])
            ->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('autre-ferme@example.test');

        $this->post(route('users.registration-requests.approve', $request))->assertNotFound();

        $this->assertDatabaseHas('registration_requests', ['id' => $request->id]);
        $this->assertDatabaseMissing('users', ['email' => 'autre-ferme@example.test']);
    }

    public function test_un_agent_ne_peut_pas_approuver_une_demande(): void
    {
        $farm = $this->ferme();
        $request = $this->demande($farm['e'], 'membre@example.test');

        $this->actingAs($farm['agent'])
            ->post(route('users.registration-requests.approve', $request))
            ->assertForbidden();

        $this->assertDatabaseHas('registration_requests', ['id' => $request->id]);
        $this->assertDatabaseMissing('users', ['email' => 'membre@example.test']);
    }

    public function test_un_administrateur_ne_peut_pas_approuver_une_demande_dont_lemail_est_deja_utilise(): void
    {
        $farm = $this->ferme();
        $request = $this->demande($farm['e'], $farm['agent']->email);

        $this->actingAs($farm['admin'])
            ->post(route('users.registration-requests.approve', $request))
            ->assertRedirect(route('users.index'))
            ->assertSessionHasErrors('registration');

        $this->assertDatabaseHas('registration_requests', ['id' => $request->id]);
        $this->assertDatabaseHas('users', ['email' => $farm['agent']->email]);
    }

    public function test_un_administrateur_peut_refuser_une_demande_de_son_exploitation(): void
    {
        $farm = $this->ferme();
        $request = $this->demande($farm['e'], 'membre@example.test');

        $this->actingAs($farm['admin'])
            ->post(route('users.registration-requests.reject', $request))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('succes', 'Demande refusée.');

        $this->assertDatabaseMissing('registration_requests', ['id' => $request->id]);
        $this->assertDatabaseMissing('users', ['email' => 'membre@example.test']);
    }

    private function demande(Exploitation $exploitation, string $email): RegistrationRequest
    {
        return RegistrationRequest::create([
            'exploitation_id' => $exploitation->id,
            'name' => 'Nouveau membre',
            'email' => $email,
            'password' => 'mot-de-passe-solide',
        ]);
    }
}
