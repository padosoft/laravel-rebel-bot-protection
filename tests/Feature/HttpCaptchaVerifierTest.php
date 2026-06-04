<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Padosoft\Rebel\BotProtection\Gateway\HttpCaptchaVerifier;

const ENDPOINT = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

it('reports success when the provider returns success=true', function (): void {
    $http = new HttpFactory;
    $http->fake([ENDPOINT => $http->response(['success' => true, 'score' => 0.95])]);

    $result = (new HttpCaptchaVerifier($http))->verify(ENDPOINT, 'secret', 'token', '203.0.113.7');

    expect($result->error)->toBeFalse()
        ->and($result->success)->toBeTrue()
        ->and($result->score)->toBe(0.95);
});

it('reports failure when the provider returns success=false', function (): void {
    $http = new HttpFactory;
    $http->fake([ENDPOINT => $http->response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

    $result = (new HttpCaptchaVerifier($http))->verify(ENDPOINT, 'secret', 'token');

    expect($result->error)->toBeFalse()
        ->and($result->success)->toBeFalse();
});

it('posts secret, response and remoteip as form fields', function (): void {
    $http = new HttpFactory;
    $http->fake([ENDPOINT => $http->response(['success' => true])]);

    (new HttpCaptchaVerifier($http))->verify(ENDPOINT, 'my-secret', 'my-token', '198.51.100.4');

    $http->assertSent(function (Request $request): bool {
        return $request->url() === ENDPOINT
            && $request['secret'] === 'my-secret'
            && $request['response'] === 'my-token'
            && $request['remoteip'] === '198.51.100.4';
    });
});

it('returns a transport error on a 5xx response', function (): void {
    $http = new HttpFactory;
    $http->fake([ENDPOINT => $http->response('boom', 500)]);

    $result = (new HttpCaptchaVerifier($http))->verify(ENDPOINT, 'secret', 'token');

    expect($result->error)->toBeTrue()
        ->and($result->success)->toBeFalse();
});

it('returns a transport error on a malformed JSON body (no success key)', function (): void {
    $http = new HttpFactory;
    $http->fake([ENDPOINT => $http->response(['unexpected' => 'shape'])]);

    $result = (new HttpCaptchaVerifier($http))->verify(ENDPOINT, 'secret', 'token');

    expect($result->error)->toBeTrue();
});

it('returns a transport error when the connection throws', function (): void {
    $http = new HttpFactory;
    $http->fake(function (): void {
        throw new ConnectionException('connection refused');
    });

    $result = (new HttpCaptchaVerifier($http))->verify(ENDPOINT, 'secret', 'token');

    expect($result->error)->toBeTrue();
});
