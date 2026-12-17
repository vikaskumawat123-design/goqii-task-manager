<?php

namespace App\Services;

/** Short-lived HMAC token for the optional Node/PostgreSQL assessment variant only. */
class InteropJwt
{
    public static function issue(array $user): ?string
    {
        $secret = (string) env('BONUS_JWT_SECRET', '');
        if (strlen($secret) < 32) {
            return null;
        }

        $ttl = max(60, min(3600, (int) env('BONUS_JWT_TTL', 900)));
        $now = time();
        $header = self::encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = self::encode([
            'sub' => (int) $user['id'],
            'role' => (string) $user['role'],
            'iat' => $now,
            'exp' => $now + $ttl,
            'iss' => 'goqii-task-manager',
        ]);
        $signature = self::base64Url(hash_hmac('sha256', $header . '.' . $payload, $secret, true));
        return $header . '.' . $payload . '.' . $signature;
    }

    private static function encode(array $value): string
    {
        return self::base64Url((string) json_encode($value, JSON_THROW_ON_ERROR));
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
