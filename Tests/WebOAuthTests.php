<?php

declare(strict_types=1);

namespace DigitalZenWorks\GoogleApiAuthorization\Tests;

use DigitalZenWorks\GoogleApiAuthorization\WebOAuth;
use DigitalZenWorks\GoogleApiAuthorization\WebOAuthState;
use Google\Client;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

final class WebOAuthTests extends AbstractAuthorizationTestCase
{
	private bool $webOauthSessionStarted = false;

	protected function tearDown(): void
	{
		if ($this->webOauthSessionStarted === true)
		{
			session_destroy();
		}

		parent::tearDown();
	}

	#[Group('web-oauth')]
	#[Test]
	public function missingWebOauthClientReturnsNull(): void
	{
		$query = ['code' => 'test-code'];

		$result = WebOAuth::authorize(null, 'https://example.invalid', $query);

		$this->assertNull($result);
	}

	#[Group('web-oauth')]
	#[RunInSeparateProcess]
	#[Test]
	#[TestWith([['error' => 'access_denied', 'code' => 'ignored']], 'denied')]
	#[TestWith([['code' => '']], 'empty code')]
	#[TestWith([['code' => ['not a string']]], 'array code')]
	#[TestWith([['code' => 'test-code'], 'file:///callback'], 'invalid URL')]
	public function invalidWebOauthCallbackSkipsExchange(
		array $query,
		string $url = 'https://example.invalid/callback'): void
	{
		$client = $this->createMock(Client::class);
		$exchange = $client->expects($this->never());
		$exchange->method('fetchAccessTokenWithAuthCode');

		$query['state'] = $this->issueWebOauthTestState($url);
		$result = WebOAuth::authorize($client, $url, $query);

		$this->assertNull($result);
	}

	#[Group('web-oauth')]
	#[RunInSeparateProcess]
	#[Test]
	#[TestWith([['error' => 'invalid_grant']], 'token response error')]
	#[TestWith([null], 'missing token response')]
	#[TestWith([['access_token' => '']], 'empty token')]
	#[TestWith([null, true], 'exchange exception')]
	public function failedWebOauthExchangeReturnsNull(
		?array $response,
		bool $throws = false): void
	{
		$client = $this->createMock(Client::class);
		$exchange = $client->expects($this->once());
		$tokenExchange = $exchange->method('fetchAccessTokenWithAuthCode');

		if ($throws === true)
		{
			$exception = new \RuntimeException('Test error');
			$tokenExchange->willThrowException($exception);
		}
		else
		{
			$tokenExchange->willReturn($response);
		}

		$url = 'https://example.invalid/callback';
		$state = $this->issueWebOauthTestState($url);
		$query = ['code' => 'test-code', 'state' => $state];

		$result = WebOAuth::authorize($client, $url, $query);

		$this->assertNull($result);
	}

	#[Group('web-oauth')]
	#[RunInSeparateProcess]
	#[Test]
	public function successfulWebOauthUsesConfiguredCallback(): void
	{
		$client = $this->createPartialMock(
			Client::class,
			['fetchAccessTokenWithAuthCode']);
		$url = 'http://localhost:8000/callback';
		$client->setRedirectUri($url);

		$token = ['access_token' => 'test-web-token'];
		$exchange = $client->expects($this->once());
		$tokenExchange = $exchange->method('fetchAccessTokenWithAuthCode');
		$tokenExchange->willReturn($token);

		$state = $this->issueWebOauthTestState($url);
		$query = ['code' => 'test-code', 'state' => $state];
		$result = WebOAuth::authorize($client, null, $query);
		$replayed = WebOAuth::authorize($client, null, $query);
		$actual = $client->getAccessToken();

		$this->assertSame($client, $result);
		$this->assertSame($token, $actual);
		$this->assertNull($replayed);
	}

	#[Group('web-oauth')]
	#[RunInSeparateProcess]
	#[Test]
	#[TestWith([null], 'missing state')]
	#[TestWith(['unrecognized-state'], 'mismatched state')]
	#[TestWith([['invalid']], 'array state')]
	public function invalidWebOauthStateSkipsExchange(mixed $state): void
	{
		$url = 'https://example.invalid/callback';
		$this->issueWebOauthTestState($url);

		$client = $this->createMock(Client::class);
		$exchange = $client->expects($this->never());
		$exchange->method('fetchAccessTokenWithAuthCode');

		$query = ['code' => 'test-code'];

		if ($state !== null)
		{
			$query['state'] = $state;
		}

		$result = WebOAuth::authorize($client, $url, $query);

		$this->assertNull($result);
	}

	private function issueWebOauthTestState(string $callbackUrl): string
	{
		if ($this->webOauthSessionStarted === false)
		{
			session_save_path($this->workingDirectory);
			$this->webOauthSessionStarted = session_start();

			$this->assertTrue($this->webOauthSessionStarted);
		}

		$state = WebOAuthState::prepare($callbackUrl, null);

		$this->assertIsString($state);

		return $state;
	}
}
