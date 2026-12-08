<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountRequest;
use App\Services\DjangoIdentityService;
use App\Support\Audit;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use JsonException;
use LogicException;
use UnexpectedValueException;

class AccountController extends Controller
{
    public function edit(Request $request, DjangoIdentityService $djangoIdentity): View
    {
        $user = $request->user();
        $profileAvailable = true;

        try {
            $profile = $djangoIdentity->profile((int) $user->getAuthIdentifier());
        } catch (ConnectionException|RequestException|JsonException|LogicException|UnexpectedValueException $exception) {
            Audit::warning('Impossible de charger le profil Django', [
                'exception' => $exception::class,
                'user_id' => $user->getAuthIdentifier(),
            ]);

            $profile = ['phone' => ''];
            $profileAvailable = false;
        }

        return view('account.edit', [
            'user' => $user,
            'phone' => $profile['phone'],
            'profileAvailable' => $profileAvailable,
        ]);
    }

    public function update(UpdateAccountRequest $request, DjangoIdentityService $djangoIdentity): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        try {
            $djangoIdentity->updateProfile(
                (int) $user->getAuthIdentifier(),
                $validated['current_password'],
                $validated['name'],
                $validated['email'],
                $validated['phone'] ?? '',
                $validated['password'] ?? null,
            );
        } catch (RequestException $exception) {
            if ($exception->response->status() === 409) {
                return back()
                    ->withErrors(['email' => 'Cette adresse e-mail est déjà utilisée.'])
                    ->withInput($request->only(['name', 'email', 'phone']));
            }

            if ($exception->response->status() === 401) {
                return back()
                    ->withErrors(['current_password' => 'Le service d’identité n’a pas confirmé le mot de passe actuel.'])
                    ->withInput($request->only(['name', 'email', 'phone']));
            }

            Audit::warning('Échec de synchronisation du profil Django', [
                'exception' => $exception::class,
                'status' => $exception->response->status(),
                'user_id' => $user->getAuthIdentifier(),
            ]);

            return back()
                ->withErrors(['account' => 'Le service de compte est temporairement indisponible.'])
                ->withInput($request->only(['name', 'email', 'phone']));
        } catch (ConnectionException|JsonException|LogicException|UnexpectedValueException $exception) {
            Audit::warning('Échec de synchronisation du profil Django', [
                'exception' => $exception::class,
                'user_id' => $user->getAuthIdentifier(),
            ]);

            return back()
                ->withErrors(['account' => 'Le service de compte est temporairement indisponible.'])
                ->withInput($request->only(['name', 'email', 'phone']));
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (isset($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        return redirect()->route('account.edit')->with('succes', 'Votre compte a été mis à jour.');
    }
}
