<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection\Tests\Support;

use Padosoft\Rebel\Core\Audit\AuditEvent;
use Padosoft\Rebel\Core\Contracts\AuditLogger;

/**
 * In-memory {@see AuditLogger} that captures recorded events so tests can assert on
 * the telemetry the bot-protection providers emit.
 */
final class SpyAuditLogger implements AuditLogger
{
    /** @var list<AuditEvent> */
    public array $events = [];

    public function record(AuditEvent $event): void
    {
        $this->events[] = $event;
    }

    public function last(): ?AuditEvent
    {
        return $this->events === [] ? null : $this->events[array_key_last($this->events)];
    }

    /** @return list<string> */
    public function types(): array
    {
        return array_map(static fn (AuditEvent $e): string => $e->type, $this->events);
    }
}
