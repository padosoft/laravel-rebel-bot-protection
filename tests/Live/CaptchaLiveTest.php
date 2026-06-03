<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory as HttpFactory;
use Padosoft\Rebel\BotProtection\Gateway\HttpCaptchaVerifier;

/**
 * LIVE tests: they hit a real CAPTCHA `siteverify` endpoint over the network.
 *
 * They run ONLY when you opt in with REBEL_BOT_LIVE=1. By default they use
 * Cloudflare Turnstile's documented "always passes" testing keys
 * (https://developers.cloudflare.com/turnstile/troubleshooting/testing/), so no real
 * widget interaction is needed. Override the endpoint/secret/token via env to verify
 * a different provider. Without REBEL_BOT_LIVE=1 they self-skip, so the offline suite
 * and external PRs never make a network call.
 */
function liveEnv(string $key, string $default = ''): string
{
    $value = getenv($key);

    return is_string($value) && $value !== '' ? $value : $default;
}

beforeEach(function (): void {
    if (liveEnv('REBEL_BOT_LIVE') !== '1') {
        test()->markTestSkipped('Live bot-protection tests are opt-in (set REBEL_BOT_LIVE=1).');
    }
});

it('verifies a token against a real siteverify endpoint', function (): void {
    $endpoint = liveEnv('REBEL_BOT_LIVE_ENDPOINT', 'https://challenges.cloudflare.com/turnstile/v0/siteverify');
    // Cloudflare's "always passes" dummy secret + response token.
    $secret = liveEnv('REBEL_BOT_LIVE_SECRET', '1x0000000000000000000000000000000AA');
    $token = liveEnv('REBEL_BOT_LIVE_TOKEN', 'XXXX.DUMMY.TOKEN.XXXX');

    $result = (new HttpCaptchaVerifier(new HttpFactory))->verify($endpoint, $secret, $token);

    expect($result->error)->toBeFalse()
        ->and($result->success)->toBeTrue();
})->group('live');
