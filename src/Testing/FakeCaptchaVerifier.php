<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection\Testing;

use Padosoft\Rebel\BotProtection\Contracts\CaptchaVerifier;
use Padosoft\Rebel\BotProtection\Verification\VerificationResult;

/**
 * Deterministic {@see CaptchaVerifier} for tests: returns a pre-programmed result
 * and records every call, with no network access. Use the named constructors to
 * model the three outcomes a provider can produce.
 */
final class FakeCaptchaVerifier implements CaptchaVerifier
{
    /** @var list<array{endpoint: string, secret: string, token: string, remoteIp: ?string}> */
    public array $calls = [];

    public function __construct(
        private readonly VerificationResult $result,
    ) {}

    /** A successful human verification (optionally with a reCAPTCHA v3 score). */
    public static function passing(?float $score = null): self
    {
        return new self(VerificationResult::ok(true, $score));
    }

    /** A completed verification that the provider rejected (bot / bad token). */
    public static function rejecting(?float $score = null): self
    {
        return new self(VerificationResult::ok(false, $score));
    }

    /** A provider/transport error (unreachable, 5xx, malformed JSON). */
    public static function erroring(): self
    {
        return new self(VerificationResult::transportError());
    }

    public function verify(string $endpoint, string $secret, string $token, ?string $remoteIp = null): VerificationResult
    {
        $this->calls[] = compact('endpoint', 'secret', 'token', 'remoteIp');

        return $this->result;
    }
}
