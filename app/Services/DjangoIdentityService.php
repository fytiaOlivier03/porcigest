<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use LogicException;
use UnexpectedValueException;

class DjangoIdentityService
{
    public function authenticate(string $email, string $password): ?int
    {
        $url = config('services.django_auth.url');
        $response = $this->signedPost($url, ['email' => $email, 'password' => $password]);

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

    /**
     * @return array{phone: string}
     */
    public function profile(int $externalId): array
    {
        $response = $this->signedPost(config('services.django_auth.profile_url'), [
            'action' => 'read',
            'external_id' => $externalId,
        ]);
        $payload = $response->throw()->json();
        $phone = is_array($payload) ? ($payload['phone'] ?? null) : null;

        if (! is_string($phone)) {
            throw new UnexpectedValueException('Django returned an invalid account profile.');
        }

        return ['phone' => $phone];
    }

    public function updateProfile(
        int $externalId,
        string $currentPassword,
        string $name,
        string $email,
        string $phone,
        ?string $newPassword,
    ): void {
        $payload = [
            'action' => 'update',
            'external_id' => $externalId,
            'current_password' => $currentPassword,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
        ];

        if ($newPassword !== null) {
            $payload['new_password'] = $newPassword;
        }

        $response = $this->signedPost(config('services.django_auth.profile_url'), $payload);
        $remotePayload = $response->throw()->json();
        $remoteExternalId = is_array($remotePayload) ? ($remotePayload['external_id'] ?? null) : null;

        if ($remoteExternalId !== $externalId) {
            throw new UnexpectedValueException('Django returned an invalid identity reference.');
        }
    }

    private function signedPost(mixed $url, array $payload): Response
    {
        $secret = config('services.django_auth.secret');

        if (! is_string($url) || $url === '' || ! is_string($secret) || $secret === '') {
            throw new LogicException('Django identity service is not configured.');
        }

        $body = json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $signature = hash_hmac('sha256', $timestamp.'.'.$nonce.'.'.$body, $secret);

        return Http::acceptJson()
            ->connectTimeout(2)
            ->timeout(5)
            ->withHeaders([
                'X-Internal-Timestamp' => $timestamp,
                'X-Internal-Nonce' => $nonce,
                'X-Internal-Signature' => $signature,
            ])
            ->withBody($body, 'application/json')
            ->post($url);
    }
}
