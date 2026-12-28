<?php

use myoutdeskllc\SalesforcePhp\SalesforceApi;
use Saloon\Exceptions\Request\ClientException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

afterEach(function () {
    MockClient::destroyGlobal();
});

test('Can login with client credentials', function () {
    $mockClient = MockClient::global([
        'https://example.my.salesforce.com/services/oauth2/token' => MockResponse::make([
            'access_token' => 'new-access-token',
            'instance_url' => 'https://example-instance.my.salesforce.com',
            'token_type'   => 'Bearer',
        ]),
        'https://example-instance.my.salesforce.com/*' => MockResponse::make(['DailyApiRequests' => ['Max' => 15000]]),
    ]);
    $api = new SalesforceApi('https://example.my.salesforce.com');

    $accessToken = $api->loginWithClientCredentials('consumer-key', 'consumer-secret');

    expect($accessToken)->toBe('new-access-token');
    expect($mockClient->getLastPendingRequest()->body()->all())->toBe([
        'grant_type'    => 'client_credentials',
        'client_id'     => 'consumer-key',
        'client_secret' => 'consumer-secret',
    ]);

    $api->getLimits();

    expect($mockClient->getLastPendingRequest())
        ->getUrl()->toStartWith('https://example-instance.my.salesforce.com/services/data/')
        ->headers()->get('Authorization')->toBe('Bearer new-access-token');
});

test('Throws the error from salesforce when a client credentials login is refused', function () {
    MockClient::global([
        MockResponse::make(['error' => 'invalid_grant', 'error_description' => 'no client credentials user enabled'], 400),
    ]);
    $api = new SalesforceApi('https://example.my.salesforce.com');

    expect(fn () => $api->loginWithClientCredentials('consumer-key', 'consumer-secret'))
        ->toThrow(ClientException::class, 'no client credentials user enabled');
});

test('Throws a clear error when salesforce does not return an access token', function (array|string $body) {
    MockClient::global([MockResponse::make($body)]);
    $api = new SalesforceApi('https://example.my.salesforce.com');

    expect(fn () => $api->loginWithClientCredentials('consumer-key', 'consumer-secret'))
        ->toThrow(RequestException::class, 'Salesforce did not return an access token and instance url.');
})->with([
    'a web page'      => ['<html>Down for maintenance</html>'],
    'no instance url' => [['access_token' => 'new-access-token']],
]);

test('Keeps the consumer key and secret out of stack traces', function () {
    MockClient::global([MockResponse::make(['error' => 'invalid_client'], 400)]);
    $ignoreArgs = ini_set('zend.exception_ignore_args', '0');

    try {
        (new SalesforceApi('https://example.my.salesforce.com'))->loginWithClientCredentials('consumer-key', 'consumer-secret');
        $trace = [];
    } catch (ClientException $e) {
        $trace = array_merge(...array_map(fn (array $frame) => $frame['args'] ?? [], $e->getTrace()));
    } finally {
        ini_set('zend.exception_ignore_args', $ignoreArgs);
    }

    expect(array_filter($trace, fn ($argument) => $argument instanceof SensitiveParameterValue))->toHaveCount(2);
    expect($trace)->not->toContain('consumer-key')->not->toContain('consumer-secret');
});
