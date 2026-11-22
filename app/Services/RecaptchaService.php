<?php

namespace App\Services;

use App\Settings\GeneralSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecaptchaService
{
    /**
     * Get the active site key (from config/env or GeneralSetting)
     */
    public static function getSiteKey(): ?string
    {
        $key = config('services.recaptcha.site_key');
        if (!empty($key)) {
            return $key;
        }

        try {
            $settings = app(GeneralSetting::class);
            return !empty($settings->recaptcha_site_key) ? $settings->recaptcha_site_key : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Get the active secret key (from config/env or GeneralSetting)
     */
    public static function getSecretKey(): ?string
    {
        $key = config('services.recaptcha.secret_key');
        if (!empty($key)) {
            return $key;
        }

        try {
            $settings = app(GeneralSetting::class);
            return !empty($settings->recaptcha_secret_key) ? $settings->recaptcha_secret_key : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Get the minimum acceptable threshold score (0.0 to 1.0, default 0.5)
     */
    public static function getMinScore(): float
    {
        $score = config('services.recaptcha.score');
        if (!is_null($score) && is_numeric($score) && (float) $score > 0) {
            return (float) $score;
        }

        try {
            $settings = app(GeneralSetting::class);
            return (float) ($settings->recaptcha_score ?? 0.5);
        } catch (\Throwable $e) {
            return 0.5;
        }
    }

    /**
     * Check whether Google reCAPTCHA v3 protection is active
     */
    public static function isEnabled(): bool
    {
        try {
            $settings = app(GeneralSetting::class);
            if (isset($settings->recaptcha_enabled) && !$settings->recaptcha_enabled) {
                // If explicitly disabled in database settings, verify if env overrides
                if (empty(config('services.recaptcha.site_key')) || empty(config('services.recaptcha.secret_key'))) {
                    return false;
                }
            }
        } catch (\Throwable $e) {
            // fallback
        }

        return !empty(self::getSiteKey()) && !empty(self::getSecretKey());
    }

    /**
     * Verify the reCAPTCHA token against Google's API
     */
    public static function verify(?string $token, ?string $action = null, ?string $ip = null): bool
    {
        if (!self::isEnabled()) {
            return true; // Transparent pass-through when keys are not configured
        }

        if (empty($token)) {
            Log::warning('reCAPTCHA verification failed: missing token for action: ' . ($action ?? 'unknown'));
            return false;
        }

        try {
            $response = Http::asForm()->timeout(6)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret'   => self::getSecretKey(),
                'response' => $token,
                'remoteip' => $ip ?? request()->ip(),
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $minScore = self::getMinScore();
                $success = ($data['success'] ?? false) && (($data['score'] ?? 0) >= $minScore);

                if (!$success) {
                    Log::warning('reCAPTCHA verification rejected spam/bot request', [
                        'action'          => $action,
                        'reported_action' => $data['action'] ?? null,
                        'score'           => $data['score'] ?? null,
                        'minScore'        => $minScore,
                        'error_codes'     => $data['error-codes'] ?? [],
                    ]);
                }

                return $success;
            }
        } catch (\Throwable $e) {
            Log::error('reCAPTCHA verification network error: ' . $e->getMessage());
        }

        return false;
    }
}
