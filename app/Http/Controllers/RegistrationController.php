<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Exploitation;
use App\Models\RegistrationRequest as AccountRegistrationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'exploitations' => Exploitation::query()
                ->where('statut', 'actif')
                ->orderBy('nom')
                ->get(['id', 'nom']),
        ]);
    }

    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        AccountRegistrationRequest::create(
            $request->safe()->only(['name', 'email', 'password', 'exploitation_id'])
        );

        return redirect()
            ->route('login')
            ->with('status', 'Votre demande a été envoyée. L’administrateur de l’exploitation la validera avant la création du compte.');
    }
}
