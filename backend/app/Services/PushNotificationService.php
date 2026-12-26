<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushNotificationService
{
    public function sendToUser(User $user, string $title, string $body, array $data = []): void
    {
        $tokens = $user->deviceTokens()->pluck('token');
        if ($tokens->isEmpty()) return;
        $accessToken = $this->accessToken();
        $projectId = (string) config('services.fcm.project_id');
        if (! $accessToken || ! $projectId) return;

        foreach ($tokens as $token) {
            try {
                $response = Http::timeout(10)->withToken($accessToken)->post(
                    'https://fcm.googleapis.com/v1/projects/'.$projectId.'/messages:send',
                    ['message' => [
                        'token' => $token,
                        'notification' => ['title' => $title, 'body' => $body],
                        'data' => collect($data)->map(fn ($value) => (string) $value)->all(),
                        'android' => ['priority' => 'high', 'notification' => ['channel_id' => 'myabp_notifications']],
                    ]],
                );
                if ($response->status() === 404 || $response->status() === 400) {
                    $user->deviceTokens()->where('token', $token)->delete();
                }
            } catch (\Throwable $exception) {
                Log::warning('FCM push failed', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
            }
        }
    }

    private function accessToken(): ?string
    {
        $email = (string) config('services.fcm.client_email');
        $privateKey = (string) config('services.fcm.private_key');
        if (! $email || ! $privateKey) return null;

        return Cache::remember('fcm.oauth.access_token', now()->addMinutes(59), function () use ($email, $privateKey) {
            $now = time();
            $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = $this->base64Url(json_encode([
                'iss' => $email, 'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600,
            ]));
            $unsigned = $header.'.'.$claim;
            if (! openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) return null;
            $jwt = $unsigned.'.'.$this->base64Url($signature);
            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt,
            ]);
            return $response->successful() ? $response->json('access_token') : null;
        });
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
