<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection\Providers;

use Padosoft\Rebel\BotProtection\Contracts\CaptchaVerifier;
use Padosoft\Rebel\BotProtection\Verification\VerificationResult;
use Padosoft\Rebel\Core\Audit\AuditEvent;
use Padosoft\Rebel\Core\Context\SecurityContext;
use Padosoft\Rebel\Core\Contracts\AuditLogger;
use Padosoft\Rebel\Core\Contracts\BotProtection;

/**
 * Shared behaviour for the real CAPTCHA-backed providers (Turnstile, reCAPTCHA,
 * hCaptcha): verify the token through the {@see CaptchaVerifier} seam, apply the
 * fail-open / fail-closed policy on a provider error, and record the decision in the
 * Rebel audit trail.
 *
 * A missing/empty token never reaches the provider — it is an immediate, audited
 * failure (no point spending a network round-trip on it). The raw token is NEVER
 * logged; only the provider name and the request's `ip_hmac` (already an HMAC).
 */
abstract class AbstractCaptchaBotProtection implements BotProtection
{
    public function __construct(
        protected readonly CaptchaVerifier $verifier,
        protected readonly AuditLogger $auditLogger,
        protected readonly string $endpoint,
        protected readonly string $secret,
        protected readonly bool $failOpen = false,
    ) {}

    /** The provider identifier recorded on audit events (e.g. 'turnstile'). */
    abstract public function provider(): string;

    /**
     * Decide whether a (non-error) verification result counts as a pass. The base
     * implementation honours the provider's boolean verdict; reCAPTCHA v3 overrides
     * this to also enforce a minimum score.
     */
    protected function isHuman(VerificationResult $result): bool
    {
        return $result->success;
    }

    public function passes(SecurityContext $context, ?string $token): bool
    {
        if ($token === null || $token === '') {
            return $this->record($context, passed: false, reason: 'missing_token');
        }

        if ($this->secret === '') {
            // Misconfiguration: no secret to verify against. Honour the fail policy.
            return $this->record($context, passed: $this->failOpen, reason: 'missing_secret');
        }

        $result = $this->verifier->verify($this->endpoint, $this->secret, $token);

        if ($result->error) {
            // Provider unreachable / unusable response: fail closed unless opted out.
            return $this->record($context, passed: $this->failOpen, reason: 'provider_error');
        }

        $passed = $this->isHuman($result);

        return $this->record(
            $context,
            passed: $passed,
            reason: $passed ? 'verified' : 'rejected',
            score: $result->score,
        );
    }

    /**
     * Persist the outcome as a `bot.check.passed` / `bot.check.failed` audit event
     * (provider + ip_hmac, never the raw token) and return the decision unchanged so
     * callers can `return $this->record(...)`.
     */
    protected function record(SecurityContext $context, bool $passed, string $reason, ?float $score = null): bool
    {
        $metadata = ['reason' => $reason];

        if ($score !== null) {
            $metadata['score'] = $score;
        }

        $this->auditLogger->record(new AuditEvent(
            type: $passed ? 'bot.check.passed' : 'bot.check.failed',
            guard: $context->guard,
            ipHmac: $context->ipHmac,
            userAgentHash: $context->userAgentHash,
            provider: $this->provider(),
            purpose: $context->purpose,
            metadata: $metadata,
        ));

        return $passed;
    }
}
