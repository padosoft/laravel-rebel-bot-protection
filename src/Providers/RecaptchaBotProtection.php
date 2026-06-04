<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection\Providers;

use Padosoft\Rebel\BotProtection\Contracts\CaptchaVerifier;
use Padosoft\Rebel\BotProtection\Verification\VerificationResult;
use Padosoft\Rebel\Core\Contracts\AuditLogger;
use Padosoft\Rebel\Core\Contracts\BotProtection;

/**
 * Google reCAPTCHA v3 {@see BotProtection}.
 *
 * reCAPTCHA v3 is frictionless and returns a `score` in [0.0, 1.0] alongside
 * `success` (1.0 = very likely human). A token passes only when the provider
 * reports `success` AND the score is at least `min_score`. A successful response
 * with no score is treated as a failure (we never silently accept a v3 token we
 * cannot risk-rank).
 */
final class RecaptchaBotProtection extends AbstractCaptchaBotProtection
{
    public function __construct(
        CaptchaVerifier $verifier,
        AuditLogger $auditLogger,
        string $endpoint,
        string $secret,
        private readonly float $minScore = 0.5,
        bool $failOpen = false,
    ) {
        parent::__construct($verifier, $auditLogger, $endpoint, $secret, $failOpen);
    }

    public function provider(): string
    {
        return 'recaptcha';
    }

    protected function isHuman(VerificationResult $result): bool
    {
        if (! $result->success || $result->score === null) {
            return false;
        }

        return $result->score >= $this->minScore;
    }
}
