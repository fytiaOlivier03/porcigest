<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use LogicException;
use UnexpectedValueException;

class DjangoAuthService
{
    public function authenticate(string $email, string $password): ?int
    {
        $url = config('services.django_auth.url');
        $secret = config('services.django_auth.secret');

        if (! is_string($url) || $url === '' || ! is_string($secret) || $secret === '') {
            throw new LogicException('Django authentication service is not configured.');
        }

        $body = json_encode(
            ['email' => $email, 'password' => $password],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $signature = hash_hmac('sha256', $timestamp.'.'.$nonce.'.'.$body, $secret);

        $response = Http::acceptJson()
            ->connectTimeout(2)
            ->timeout(5)
            ->withHeaders([
                'X-Internal-Timestamp' => $timestamp,
                'X-Internal-Nonce' => $nonce,
                'X-Internal-Signature' => $signature,
            ])
            ->withBody($body, 'application/json')
            ->post($url);

        if ($response->unauthorized()) {
            return null;
        }

        $payload = $response->throw()->json();
        $externalId = is_array($payload) ? ($payload['external_id'] ?? null) : null;

        if (! is_int($externalId) || $externalId < 1) {
            throw new UnexpectedValueException('Django returned an invalid identity reference.');
        }

        return $externalId;
    }
}
