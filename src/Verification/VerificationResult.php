<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection\Verification;

/**
 * Immutable result of a CAPTCHA `siteverify` call.
 *
 * `error` is true when the provider could not be reached or returned an
 * unusable response (transport failure, non-2xx, malformed JSON). In that case
 * `success`/`score` are not meaningful and the BotProtection provider applies its
 * fail-open / fail-closed policy. On a normal verification `error` is false and
 * `success` carries the provider's verdict (`score` is set for reCAPTCHA v3 only).
 */
final readonly class VerificationResult
{
    public function __construct(
        public bool $success,
        public bool $error = false,
        public ?float $score = null,
    ) {}

    public static function ok(bool $success, ?float $score = null): self
    {
        return new self(success: $success, error: false, score: $score);
    }

    public static function transportError(): self
    {
        return new self(success: false, error: true, score: null);
    }
}
