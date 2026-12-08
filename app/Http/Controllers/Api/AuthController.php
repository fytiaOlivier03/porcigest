<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\DjangoIdentityService;
use App\Support\Audit;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use JsonException;
use LogicException;
use UnexpectedValueException;

class AuthController extends Controller
{
    public function login(LoginRequest $request, DjangoIdentityService $djangoIdentity): JsonResponse
    {
        try {
            $externalId = $djangoIdentity->authenticate($request->string('email')->toString(), $request->string('password')->toString());
        } catch (ConnectionException|RequestException|JsonException|LogicException|UnexpectedValueException $exception) {
            Audit::warning('Service d’authentification Django indisponible', [
                'exception' => $exception::class,
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Service d’authentification indisponible.'], 503);
        }

        $user = $externalId === null ? null : User::find($externalId);

        if (! $user || ! $user->actif) {
            Audit::warning('Échec de connexion API', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Identifiants invalides.'], 401);
        }

        return response()->json(['token' => $user->createToken('api')->plainTextToken]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }
}
