<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection\Providers;

use Padosoft\Rebel\Core\Contracts\BotProtection;

/**
 * Cloudflare Turnstile {@see BotProtection}.
 *
 * Verifies the widget token against Turnstile's `siteverify` endpoint. Turnstile
 * returns a plain boolean `success`, so the base boolean verdict is used as-is.
 */
final class TurnstileBotProtection extends AbstractCaptchaBotProtection
{
    public function provider(): string
    {
        return 'turnstile';
    }
}
