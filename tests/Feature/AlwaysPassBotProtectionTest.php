<?php

declare(strict_types=1);

use Padosoft\Rebel\BotProtection\Providers\AlwaysPassBotProtection;
use Padosoft\Rebel\BotProtection\Tests\Support\SpyAuditLogger;
use Padosoft\Rebel\Core\Context\SecurityContext;

it('always passes and records a disabled bot check', function (): void {
    $audit = new SpyAuditLogger;
    $gate = new AlwaysPassBotProtection($audit);
    $ctx = new SecurityContext('req-1', ipHmac: 'ip-hmac');

    expect($gate->passes($ctx, null))->toBeTrue()
        ->and($gate->passes($ctx, 'whatever'))->toBeTrue()
        ->and($audit->last()?->type)->toBe('bot.check.passed')
        ->and($audit->last()?->provider)->toBe('always')
        ->and($audit->last()?->metadata['reason'] ?? null)->toBe('disabled');
});
