<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection\Providers;

use Padosoft\Rebel\Core\Contracts\BotProtection;

/**
 * hCaptcha {@see BotProtection}.
 *
 * Verifies the widget token against hCaptcha's `siteverify` endpoint. hCaptcha
 * returns a plain boolean `success`, so the base boolean verdict is used as-is.
 */
final class HcaptchaBotProtection extends AbstractCaptchaBotProtection
{
    public function provider(): string
    {
        return 'hcaptcha';
    }
}
