<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection\Contracts;

use Padosoft\Rebel\BotProtection\Gateway\HttpCaptchaVerifier;
use Padosoft\Rebel\BotProtection\Verification\VerificationResult;

/**
 * Thin seam over a CAPTCHA provider's `siteverify` endpoint so the bot-protection
 * providers stay fully unit-testable offline.
 *
 * The production implementation ({@see HttpCaptchaVerifier})
 * wraps Laravel's HTTP client; tests bind a fake (or fake the HTTP client) instead of
 * hitting the network. Implementations MUST NOT throw on a transport/provider error:
 * they return a {@see VerificationResult} with `error: true`, and the calling
 * BotProtection provider decides fail-open vs fail-closed.
 */
interface CaptchaVerifier
{
    /**
     * Verify a CAPTCHA token against the given provider endpoint.
     *
     * @param  string  $endpoint  The provider's siteverify URL.
     * @param  string  $secret  The provider's server-side secret key.
     * @param  string  $token  The client-supplied response token.
     * @param  string|null  $remoteIp  Optional remote IP (cleartext, never persisted here).
     */
    public function verify(string $endpoint, string $secret, string $token, ?string $remoteIp = null): VerificationResult;
}
