<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection\Gateway;

use Illuminate\Http\Client\Factory as HttpFactory;
use Padosoft\Rebel\BotProtection\Contracts\CaptchaVerifier;
use Padosoft\Rebel\BotProtection\Verification\VerificationResult;
use Throwable;

/**
 * Real {@see CaptchaVerifier} backed by Laravel's HTTP client.
 *
 * All three supported providers (Cloudflare Turnstile, Google reCAPTCHA v3,
 * hCaptcha) share the same `siteverify` contract: POST a form body of
 * `secret` + `response` (+ optional `remoteip`) and read back a JSON object with a
 * boolean `success` (and, for reCAPTCHA v3, a float `score`). Any transport error,
 * non-2xx response or malformed JSON is converted into
 * {@see VerificationResult::transportError()} — this class never throws.
 */
final class HttpCaptchaVerifier implements CaptchaVerifier
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly int $timeout = 5,
    ) {}

    public function verify(string $endpoint, string $secret, string $token, ?string $remoteIp = null): VerificationResult
    {
        $payload = [
            'secret' => $secret,
            'response' => $token,
        ];

        if ($remoteIp !== null && $remoteIp !== '') {
            $payload['remoteip'] = $remoteIp;
        }

        try {
            $response = $this->http
                ->asForm()
                ->timeout($this->timeout)
                ->post($endpoint, $payload);
        } catch (Throwable) {
            // Network/transport failure (DNS, timeout, connection refused…).
            return VerificationResult::transportError();
        }

        if ($response->failed()) {
            return VerificationResult::transportError();
        }

        /** @var array<array-key, mixed> $body */
        $body = $response->json();

        if (! array_key_exists('success', $body)) {
            // Malformed / unexpected payload — treat as a provider error, not a pass.
            return VerificationResult::transportError();
        }

        $success = $body['success'] === true;
        $score = array_key_exists('score', $body) && is_numeric($body['score'])
            ? (float) $body['score']
            : null;

        return VerificationResult::ok($success, $score);
    }
}
