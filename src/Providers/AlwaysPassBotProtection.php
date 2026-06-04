<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection\Providers;

use Padosoft\Rebel\Core\Audit\AuditEvent;
use Padosoft\Rebel\Core\Context\SecurityContext;
use Padosoft\Rebel\Core\Contracts\AuditLogger;
use Padosoft\Rebel\Core\Contracts\BotProtection;

/**
 * No-op {@see BotProtection}: every request passes.
 *
 * This is the explicit opt-out / local-dev driver (and the safe default when no
 * provider is configured). It still records a `bot.check.passed` audit event — with
 * the `always` provider and a `disabled` reason — so the panel honestly shows that
 * the gate ran but was not enforcing, rather than hiding the fact entirely.
 */
final class AlwaysPassBotProtection implements BotProtection
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function passes(SecurityContext $context, ?string $token): bool
    {
        $this->auditLogger->record(new AuditEvent(
            type: 'bot.check.passed',
            guard: $context->guard,
            ipHmac: $context->ipHmac,
            userAgentHash: $context->userAgentHash,
            provider: 'always',
            purpose: $context->purpose,
            metadata: ['reason' => 'disabled'],
        ));

        return true;
    }
}
