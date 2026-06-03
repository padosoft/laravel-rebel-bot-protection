<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * Service provider for the laravel-rebel-bot-protection package (initial skeleton).
 * The full implementation will arrive in its roadmap macro-task.
 */
final class RebelBotProtectionServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package->name('laravel-rebel-bot-protection');
    }
}
