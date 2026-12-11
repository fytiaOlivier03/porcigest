<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Models\RegistrationRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('gerer-utilisateurs');

        return view('users.index', [
            'users' => User::where('exploitation_id', $request->user()->exploitation_id)->orderBy('name')->get(),
            'registrationRequests' => RegistrationRequest::query()
                ->where('exploitation_id', $request->user()->exploitation_id)
                ->orderBy('created_at')
                ->get(),
        ]);
    }

    public function store(StoreUserRequest $request)
    {
        $user = new User($request->validated());
        $user->exploitation_id = $request->user()->exploitation_id;   // jamais issu du formulaire
        $user->save();

        return back()->with('succes', 'Compte créé.');
    }

    public function approveRequest(Request $request, RegistrationRequest $registrationRequest): RedirectResponse
    {
        Gate::authorize('gerer-utilisateurs');

        $approved = DB::transaction(function () use ($request, $registrationRequest): bool {
            $pendingRequest = RegistrationRequest::query()
                ->whereKey($registrationRequest->getKey())
                ->where('exploitation_id', $request->user()->exploitation_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (User::query()->where('email', $pendingRequest->email)->exists()) {
                return false;
            }

            $user = new User([
                'name' => $pendingRequest->name,
                'email' => $pendingRequest->email,
                'password' => $pendingRequest->password,
                'role' => 'agent',
                'actif' => true,
            ]);
            $user->exploitation_id = $pendingRequest->exploitation_id;
            $user->save();

            $pendingRequest->delete();

            return true;
        });

        if (! $approved) {
            return redirect()
                ->route('users.index')
                ->withErrors(['registration' => 'Un compte utilise déjà cette adresse e-mail. Refusez cette demande.']);
        }

        return redirect()->route('users.index')->with('succes', 'Demande acceptée : le compte agent a été créé.');
    }

    public function rejectRequest(Request $request, RegistrationRequest $registrationRequest): RedirectResponse
    {
        Gate::authorize('gerer-utilisateurs');

        DB::transaction(function () use ($request, $registrationRequest): void {
            $pendingRequest = RegistrationRequest::query()
                ->whereKey($registrationRequest->getKey())
                ->where('exploitation_id', $request->user()->exploitation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $pendingRequest->delete();
        });

        return redirect()->route('users.index')->with('succes', 'Demande refusée.');
    }

    public function toggle(Request $request, User $user)
    {
        Gate::authorize('gerer-utilisateurs');
        // User n'a pas de scope global : isolation vérifiée explicitement.
        abort_unless($user->exploitation_id === $request->user()->exploitation_id, 404);

        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Vous ne pouvez pas désactiver votre propre compte.']);
        }
        $user->update(['actif' => ! $user->actif]);

        return back()->with('succes', 'Statut du compte modifié.');
    }
}
