<?php

declare(strict_types=1);

use Padosoft\Rebel\BotProtection\Providers\HcaptchaBotProtection;
use Padosoft\Rebel\BotProtection\Providers\RecaptchaBotProtection;
use Padosoft\Rebel\BotProtection\Providers\TurnstileBotProtection;
use Padosoft\Rebel\BotProtection\Testing\FakeCaptchaVerifier;
use Padosoft\Rebel\BotProtection\Tests\Support\SpyAuditLogger;
use Padosoft\Rebel\Core\Context\SecurityContext;

function ctx(): SecurityContext
{
    return (new SecurityContext('req-1', ipHmac: 'ip-hmac', userAgentHash: 'ua-hash'))
        ->withGuard('customers')
        ->withPurpose('customer-login');
}

dataset('boolean_providers', [
    'turnstile' => [fn ($verifier, $audit) => new TurnstileBotProtection($verifier, $audit, 'https://example.test/verify', 'secret'), 'turnstile'],
    'hcaptcha' => [fn ($verifier, $audit) => new HcaptchaBotProtection($verifier, $audit, 'https://example.test/verify', 'secret'), 'hcaptcha'],
]);

it('passes on a valid token', function (callable $make, string $name): void {
    $audit = new SpyAuditLogger;
    $gate = $make(FakeCaptchaVerifier::passing(), $audit);

    expect($gate->passes(ctx(), 'good-token'))->toBeTrue()
        ->and($audit->last()?->type)->toBe('bot.check.passed')
        ->and($audit->last()?->provider)->toBe($name)
        ->and($audit->last()?->ipHmac)->toBe('ip-hmac');
})->with('boolean_providers');

it('fails on an invalid token', function (callable $make, string $name): void {
    $audit = new SpyAuditLogger;
    $gate = $make(FakeCaptchaVerifier::rejecting(), $audit);

    expect($gate->passes(ctx(), 'bad-token'))->toBeFalse()
        ->and($audit->last()?->type)->toBe('bot.check.failed')
        ->and($audit->last()?->provider)->toBe($name);
})->with('boolean_providers');

it('fails on a missing/empty token without calling the provider', function (callable $make): void {
    $audit = new SpyAuditLogger;
    $verifier = FakeCaptchaVerifier::passing();
    $gate = $make($verifier, $audit);

    expect($gate->passes(ctx(), null))->toBeFalse()
        ->and($gate->passes(ctx(), ''))->toBeFalse()
        ->and($verifier->calls)->toBe([])
        ->and($audit->last()?->type)->toBe('bot.check.failed');
})->with('boolean_providers');

it('fails closed on a provider error by default', function (callable $make): void {
    $audit = new SpyAuditLogger;
    $gate = $make(FakeCaptchaVerifier::erroring(), $audit);

    expect($gate->passes(ctx(), 'good-token'))->toBeFalse()
        ->and($audit->last()?->type)->toBe('bot.check.failed')
        ->and($audit->last()?->metadata['reason'] ?? null)->toBe('provider_error');
})->with('boolean_providers');

it('fails open on a provider error when fail_open is true', function (): void {
    $audit = new SpyAuditLogger;
    $gate = new TurnstileBotProtection(FakeCaptchaVerifier::erroring(), $audit, 'https://example.test/verify', 'secret', failOpen: true);

    expect($gate->passes(ctx(), 'good-token'))->toBeTrue()
        ->and($audit->last()?->type)->toBe('bot.check.passed')
        ->and($audit->last()?->metadata['reason'] ?? null)->toBe('provider_error');
});

it('forwards the endpoint and secret to the verifier', function (): void {
    $audit = new SpyAuditLogger;
    $verifier = FakeCaptchaVerifier::passing();
    $gate = new HcaptchaBotProtection($verifier, $audit, 'https://hcaptcha.test/siteverify', 'super-secret');

    $gate->passes(ctx(), 'token-123');

    expect($verifier->calls)->toHaveCount(1)
        ->and($verifier->calls[0]['endpoint'])->toBe('https://hcaptcha.test/siteverify')
        ->and($verifier->calls[0]['secret'])->toBe('super-secret')
        ->and($verifier->calls[0]['token'])->toBe('token-123');
});

it('never records the raw token in the audit metadata', function (): void {
    $audit = new SpyAuditLogger;
    $gate = new TurnstileBotProtection(FakeCaptchaVerifier::passing(), $audit, 'https://example.test/verify', 'secret');

    $gate->passes(ctx(), 'top-secret-token');

    expect(json_encode($audit->last()?->metadata))->not->toContain('top-secret-token');
});

it('fails closed when the secret is not configured', function (): void {
    $audit = new SpyAuditLogger;
    $verifier = FakeCaptchaVerifier::passing();
    $gate = new TurnstileBotProtection($verifier, $audit, 'https://example.test/verify', '');

    expect($gate->passes(ctx(), 'token'))->toBeFalse()
        ->and($verifier->calls)->toBe([])
        ->and($audit->last()?->metadata['reason'] ?? null)->toBe('missing_secret');
});

// --- reCAPTCHA v3 score handling -------------------------------------------------

it('passes a reCAPTCHA token at or above min_score', function (): void {
    $audit = new SpyAuditLogger;
    $gate = new RecaptchaBotProtection(FakeCaptchaVerifier::passing(0.9), $audit, 'https://recaptcha.test/verify', 'secret', minScore: 0.5);

    expect($gate->passes(ctx(), 'token'))->toBeTrue()
        ->and($audit->last()?->type)->toBe('bot.check.passed')
        ->and($audit->last()?->metadata['score'] ?? null)->toBe(0.9);
});

it('fails a reCAPTCHA token below min_score', function (): void {
    $audit = new SpyAuditLogger;
    $gate = new RecaptchaBotProtection(FakeCaptchaVerifier::passing(0.2), $audit, 'https://recaptcha.test/verify', 'secret', minScore: 0.5);

    expect($gate->passes(ctx(), 'token'))->toBeFalse()
        ->and($audit->last()?->type)->toBe('bot.check.failed');
});

it('fails a successful reCAPTCHA response that carries no score', function (): void {
    $audit = new SpyAuditLogger;
    $gate = new RecaptchaBotProtection(FakeCaptchaVerifier::passing(null), $audit, 'https://recaptcha.test/verify', 'secret', minScore: 0.5);

    expect($gate->passes(ctx(), 'token'))->toBeFalse();
});
