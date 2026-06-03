<?php

declare(strict_types=1);

use Padosoft\Rebel\BotProtection\Providers\AlwaysPassBotProtection;
use Padosoft\Rebel\BotProtection\Providers\HcaptchaBotProtection;
use Padosoft\Rebel\BotProtection\Providers\RecaptchaBotProtection;
use Padosoft\Rebel\BotProtection\Providers\TurnstileBotProtection;
use Padosoft\Rebel\Core\Contracts\BotProtection;

it('binds the always-pass driver by default', function (): void {
    expect($this->app->make(BotProtection::class))->toBeInstanceOf(AlwaysPassBotProtection::class);
});

it('resolves the turnstile driver from config', function (): void {
    config()->set('rebel-bot-protection.driver', 'turnstile');

    expect($this->app->make(BotProtection::class))->toBeInstanceOf(TurnstileBotProtection::class);
});

it('resolves the recaptcha driver from config', function (): void {
    config()->set('rebel-bot-protection.driver', 'recaptcha');

    expect($this->app->make(BotProtection::class))->toBeInstanceOf(RecaptchaBotProtection::class);
});

it('resolves the hcaptcha driver from config', function (): void {
    config()->set('rebel-bot-protection.driver', 'hcaptcha');

    expect($this->app->make(BotProtection::class))->toBeInstanceOf(HcaptchaBotProtection::class);
});

it('falls back to always-pass for an unknown driver', function (): void {
    config()->set('rebel-bot-protection.driver', 'definitely-not-a-driver');

    expect($this->app->make(BotProtection::class))->toBeInstanceOf(AlwaysPassBotProtection::class);
});
