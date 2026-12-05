<?php

declare(strict_types=1);

namespace DigitalZenWorks\GoogleApiAuthorization\Tests;

use DigitalZenWorks\GoogleApiAuthorization\DesktopOAuth;
use Google\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[Group('desktop-oauth')]
final class DesktopOAuthTests extends TestCase
{
	private array $consentParameters = [];

	private ?string $callbackQuery = 'code=test-code';

	private bool $sendState = true;

	#[Test]
	public function desktopOauthExchangesCodeWithPkce(): void
	{
		$history = [];
		$recordRequest = Middleware::history($history);
		$response = new Response(
			200,
			[],
			'{"access_token":"test-token","refresh_token":"test-refresh"}');
		$handler = new MockHandler([$response]);
		$stack = HandlerStack::create($handler);
		$stack->push($recordRequest);
		$http = new \GuzzleHttp\Client(['handler' => $stack]);
		$client = $this->createDesktopClient();
		$client->setHttpClient($http);

		$tokens = DesktopOAuth::requestTokens($client, $this->submitCallback(...), 1);
		$parameters = $this->consentParameters;

		$this->assertSame('test-token', $tokens['access_token']);
		$this->assertSame('test-refresh', $tokens['refresh_token']);
		$this->assertIsInt($tokens['created']);

		$this->assertCount(1, $history);
		$request = $history[0]['request'];
		$this->assertSame(Client::OAUTH2_TOKEN_URI, (string) $request->getUri());
		$body = (string) $request->getBody();
		parse_str($body, $form);
		$this->assertSame('test-code', $form['code']);
		$this->assertSame('authorization_code', $form['grant_type']);
		$this->assertSame('test-id', $form['client_id']);
		$this->assertSame('test-secret', $form['client_secret']);
		$this->assertSame($parameters['redirect_uri'], $form['redirect_uri']);

		$digest = hash('sha256', $form['code_verifier'], true);
		$challenge = rtrim(strtr(base64_encode($digest), '+/', '-_'), '=');
		$this->assertSame('S256', $parameters['code_challenge_method']);
		$this->assertSame($challenge, $parameters['code_challenge']);
		$this->assertArrayNotHasKey('code_verifier', $parameters);
	}

	#[Test]
	#[TestWith(['error=access_denied', true], 'consent denied')]
	#[TestWith(['code=test-code&state=wrong', false], 'state mismatch')]
	#[TestWith(['code=test-code', false], 'missing state')]
	#[TestWith(['code=test-code&state=wrong', true], 'duplicate state')]
	#[TestWith([null, false], 'timeout')]
	public function desktopOauthSkipsExchangeWithoutValidConsent(
		?string $response,
		bool $sendState): void
	{
		$client = $this->createDesktopClient();
		$http = $this->createMock(ClientInterface::class);
		$exchange = $http->expects($this->never());
		$exchange->method('send');
		$client->setHttpClient($http);
		$this->callbackQuery = $response;
		$this->sendState = $sendState;

		$displayUrl = $this->submitCallback(...);
		$tokens = DesktopOAuth::requestTokens($client, $displayUrl, 0.1);

		$this->assertNull($tokens);
	}

	private function createDesktopClient(): Client
	{
		$client = new Client();
		$client->setClientId('test-id');
		$client->setClientSecret('test-secret');
		$client->setScopes(['email']);

		return $client;
	}

	private function submitCallback(string $url): void
	{
		$query = $this->callbackQuery;
		if ($query === null)
		{
			return;
		}

		$consentQuery = parse_url($url, PHP_URL_QUERY);
		$this->assertIsString($consentQuery);
		parse_str($consentQuery, $parameters);
		$this->consentParameters = $parameters;

		$redirectUri = $parameters['redirect_uri'];
		$this->assertMatchesRegularExpression(
			'~^http://127\.0\.0\.1:[1-9][0-9]*/oauth2/callback$~',
			$redirectUri);
		$address = parse_url($redirectUri);
		$endpoint = 'tcp://' . $address['host'] . ':' . $address['port'];
		$connection = stream_socket_client($endpoint, timeout: 1);
		$this->assertIsResource($connection);

		try
		{
			if ($this->sendState === true)
			{
				$query .= '&state=' . rawurlencode($parameters['state']);
			}

			$target = $address['path'] . '?' . $query;
			$headers = "GET $target HTTP/1.1\r\nHost: 127.0.0.1\r\n\r\n";
			$written = fwrite($connection, $headers);
			$this->assertSame(strlen($headers), $written);
		}
		finally
		{
			fclose($connection);
		}
	}
}
