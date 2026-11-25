<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class RecaptchaVerifier
{
    public function verify(string $token): bool
    {
        $secret = config('services.recaptcha.secret_key');
        $siteKey = config('services.recaptcha.site_key');
        $hostnames = config('services.recaptcha.hostnames', []);
        $minScore = config('services.recaptcha.min_score', 0.5);

        if (!$secret || !$siteKey || $hostnames === [] || $minScore < 0 || $minScore > 1) {
            return false;
        }

        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(8)->post(
                'https://www.google.com/recaptcha/api/siteverify',
                ['secret' => $secret, 'response' => $token]
            );
        } catch (ConnectionException $exception) {
            return false;
        }

        $data = $response->json();

        return $response->successful()
            && is_array($data)
            && ($data['success'] ?? false) === true
            && ($data['action'] ?? null) === 'login'
            && is_numeric($data['score'] ?? null)
            && $data['score'] >= $minScore
            && $data['score'] <= 1
            && in_array($data['hostname'] ?? null, $hostnames, true);
    }
}
