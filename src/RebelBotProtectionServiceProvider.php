<?php

declare(strict_types=1);

namespace Padosoft\Rebel\BotProtection;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Padosoft\Rebel\BotProtection\Contracts\CaptchaVerifier;
use Padosoft\Rebel\BotProtection\Gateway\HttpCaptchaVerifier;
use Padosoft\Rebel\BotProtection\Providers\AlwaysPassBotProtection;
use Padosoft\Rebel\BotProtection\Providers\HcaptchaBotProtection;
use Padosoft\Rebel\BotProtection\Providers\RecaptchaBotProtection;
use Padosoft\Rebel\BotProtection\Providers\TurnstileBotProtection;
use Padosoft\Rebel\Core\Contracts\AuditLogger;
use Padosoft\Rebel\Core\Contracts\BotProtection;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * Wires the configured CAPTCHA / bot-protection driver to the core
 * {@see BotProtection} contract, so any Rebel package that depends on the contract
 * (Channels, email-OTP, step-up…) automatically gets the gate the host app chose
 * via `rebel-bot-protection.driver`.
 *
 * The HTTP seam ({@see CaptchaVerifier}) is bound separately so tests can swap a
 * fake (or fake Laravel's HTTP client) without touching the network.
 */
final class RebelBotProtectionServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-rebel-bot-protection')
            ->hasConfigFile('rebel-bot-protection');
    }

    public function packageRegistered(): void
    {
        // Default HTTP-backed verifier (only used by the real providers). Bound lazily
        // and guarded so a test can register a fake verifier first.
        if (! $this->app->bound(CaptchaVerifier::class)) {
            $this->app->singleton(
                CaptchaVerifier::class,
                static fn (Application $app): HttpCaptchaVerifier => new HttpCaptchaVerifier($app->make(HttpFactory::class)),
            );
        }

        // Bind the contract to the configured driver, but only if nothing else already
        // claimed it (another package or a test can override the binding).
        if (! $this->app->bound(BotProtection::class)) {
            $this->app->singleton(BotProtection::class, fn (Application $app): BotProtection => $this->makeDriver($app));
        }
    }

    private function makeDriver(Application $app): BotProtection
    {
        $config = $app->make(Repository::class);
        $auditLogger = $app->make(AuditLogger::class);
        $verifier = $app->make(CaptchaVerifier::class);
        $failOpen = (bool) $config->get('rebel-bot-protection.fail_open', false);

        $driver = $this->stringConfig($config, 'driver');

        return match ($driver) {
            'turnstile' => new TurnstileBotProtection(
                $verifier,
                $auditLogger,
                $this->stringConfig($config, 'turnstile.endpoint'),
                $this->stringConfig($config, 'turnstile.secret'),
                $failOpen,
            ),
            'recaptcha' => new RecaptchaBotProtection(
                $verifier,
                $auditLogger,
                $this->stringConfig($config, 'recaptcha.endpoint'),
                $this->stringConfig($config, 'recaptcha.secret'),
                $this->floatConfig($config, 'recaptcha.min_score', 0.5),
                $failOpen,
            ),
            'hcaptcha' => new HcaptchaBotProtection(
                $verifier,
                $auditLogger,
                $this->stringConfig($config, 'hcaptcha.endpoint'),
                $this->stringConfig($config, 'hcaptcha.secret'),
                $failOpen,
            ),
            // 'always' and any unknown/typo'd driver fall back to the no-op gate.
            default => new AlwaysPassBotProtection($auditLogger),
        };
    }

    private function stringConfig(Repository $config, string $key): string
    {
        $value = $config->get("rebel-bot-protection.{$key}");

        return is_string($value) ? $value : '';
    }

    private function floatConfig(Repository $config, string $key, float $default): float
    {
        $value = $config->get("rebel-bot-protection.{$key}");

        return is_numeric($value) ? (float) $value : $default;
    }
}
