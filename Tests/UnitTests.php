<?php

declare(strict_types=1);

namespace DigitalZenWorks\GoogleApiAuthorization\Tests;

use DigitalZenWorks\GoogleApiAuthorization\Authorizer;
use DigitalZenWorks\GoogleApiAuthorization\Mode;
use Google\Client;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\MockObject\MockObject;

final class UnitTests extends AbstractAuthorizationTestCase
{
	private string $credentialsFilePath = 'credentials.json';

	private string $tokensFilePath = 'tokens.json';

	private array $tokens = ['access_token' => 'test-token'];

	private bool $webOauthSessionStarted = false;

	protected function setUp(): void
	{
		parent::setUp();

		$credentials =
		[
			'web' =>
			[
				'client_id'     => 'test-client-id',
				'client_secret' => 'test-client-secret',
				'redirect_uris' => ['http://localhost'],
			],
		];

		$credentialsJson = json_encode($credentials, JSON_THROW_ON_ERROR);
		$tokensJson = json_encode($this->tokens, JSON_THROW_ON_ERROR);
		$credentialsBytes =
			file_put_contents($this->credentialsFilePath, $credentialsJson);
		$tokenBytes = file_put_contents($this->tokensFilePath, $tokensJson);
		if ($credentialsBytes === false || $tokenBytes === false)
		{
			throw new \RuntimeException('Cannot write token test fixtures.');
		}
	}

	protected function tearDown(): void
	{
		if ($this->webOauthSessionStarted === true)
		{
			session_destroy();
		}

		parent::tearDown();
	}

	public function testSanityCheck(): void
	{
		$this->assertFileIsReadable($this->credentialsFilePath);
		$this->assertFileIsReadable($this->tokensFilePath);
	}

	public function testTokenFileConfiguresClient(): void
	{
		$this->writeLocalTokenFixture();

		$jsonFlags = JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR;
		$expectedContents = json_encode($this->tokens, $jsonFlags) . PHP_EOL;
		$bytesWritten = file_put_contents($this->tokensFilePath, $expectedContents);

		$this->assertNotFalse($bytesWritten);

		$client = Authorizer::authorizeToken(
			$this->credentialsFilePath,
			$this->tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			false);

		$this->assertInstanceOf(Client::class, $client);

		$actualToken = $client->getAccessToken();
		$actualContents = file_get_contents($this->tokensFilePath);

		$this->assertSame($this->tokens, $actualToken);
		$this->assertSame($expectedContents, $actualContents);
	}

	#[Group('token-loading')]
	#[Test]
	public function omittedTokenPathUsesLocalFile(): void
	{
		$expected = $this->writeLocalTokenFixture();
		$scopes = ['https://www.googleapis.com/auth/drive'];

		$client = Authorizer::authorizeToken(
			$this->credentialsFilePath,
			null,
			'Test',
			$scopes,
			false);

		$this->assertInstanceOf(Client::class, $client);

		$actual = $client->getAccessToken();

		$this->assertSame($expected, $actual);
	}

	#[Group('token-loading')]
	#[Test]
	#[TestWith([null], 'missing file')]
	#[TestWith(['{invalid'], 'malformed JSON')]
	#[TestWith(['"token"'], 'scalar JSON')]
	#[TestWith(['{"refresh_token":"test-refresh"}'], 'missing access token')]
	#[TestWith(['{"access_token":""}'], 'empty access token')]
	#[TestWith(['{"access_token":123}'], 'non-string access token')]
	#[TestWith(['{"access_token":"token","error":"invalid_grant"}'], 'API error')]
	public function invalidExplicitTokenFileFails(?string $contents): void
	{
		$this->writeLocalTokenFixture();
		$path = 'missing-tokens.json';

		if ($contents !== null)
		{
			$path = $this->tokensFilePath;
			$bytesWritten = file_put_contents($path, $contents);

			$this->assertNotFalse($bytesWritten);
		}

		$scopes = ['https://www.googleapis.com/auth/drive'];
		$this->expectOutputString('');

		$client = Authorizer::authorizeToken(
			$this->credentialsFilePath,
			$path,
			'Test',
			$scopes,
			false);

		$this->assertNull($client);
	}

	#[Group('token-persistence')]
	#[Test]
	public function completeTokenResponseReplacesExistingFile(): void
	{
		$tokens = ['access_token' => 'replacement-token'];
		$client = new Client();
		$applyToken = new \ReflectionMethod(Authorizer::class, 'setAccessToken');

		$result = $applyToken->invoke(
			null,
			$client,
			$tokens,
			$this->tokensFilePath,
			false);

		$contents = file_get_contents($this->tokensFilePath);
		$savedTokens = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

		$this->assertSame($client, $result);
		$this->assertSame($tokens, $savedTokens);
	}

	#[Group('token-persistence')]
	#[Test]
	public function encodingFailurePreservesExistingTokenFile(): void
	{
		$tokens = ['access_token' => "\xFF"];
		$client = new Client();
		$applyToken = new \ReflectionMethod(Authorizer::class, 'setAccessToken');
		$previousContents = file_get_contents($this->tokensFilePath);
		$warning = 'WARNING: Could not save token file - ' .
			$this->tokensFilePath . PHP_EOL;

		$this->expectOutputString($warning);

		$result = $applyToken->invoke(
			null,
			$client,
			$tokens,
			$this->tokensFilePath,
			true);

		$actualContents = file_get_contents($this->tokensFilePath);

		$this->assertSame($client, $result);
		$this->assertSame($previousContents, $actualContents);
	}

	#[Group('token-persistence')]
	#[Test]
	public function replacementFailureRemovesTemporaryFile(): void
	{
		$tokens = ['access_token' => 'replacement-token'];
		$client = new Client();
		$applyToken = new \ReflectionMethod(Authorizer::class, 'setAccessToken');
		$previousFiles = scandir($this->workingDirectory);

		$this->expectOutputString('');

		$result = $applyToken->invoke(null, $client, $tokens, '.', false);
		$actualFiles = scandir($this->workingDirectory);

		$this->assertSame($client, $result);
		$this->assertSame($previousFiles, $actualFiles);
	}

	#[Group('web-oauth')]
	#[Test]
	public function missingWebOauthClientReturnsNull(): void
	{
		$authorize = new \ReflectionMethod(Authorizer::class, 'authorizeWebOauth');
		$query = ['code' => 'test-code'];

		$result = $authorize->invoke(null, null, 'https://example.invalid', $query);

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

		$authorize = new \ReflectionMethod(Authorizer::class, 'authorizeWebOauth');
		$query['state'] = $this->issueWebOauthTestState($url);
		$result = $authorize->invoke(null, $client, $url, $query);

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

		$authorize = new \ReflectionMethod(Authorizer::class, 'authorizeWebOauth');
		$url = 'https://example.invalid/callback';
		$state = $this->issueWebOauthTestState($url);
		$query = ['code' => 'test-code', 'state' => $state];

		$result = $authorize->invoke(null, $client, $url, $query);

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

		$authorize = new \ReflectionMethod(Authorizer::class, 'authorizeWebOauth');
		$state = $this->issueWebOauthTestState($url);
		$query = ['code' => 'test-code', 'state' => $state];
		$result = $authorize->invoke(null, $client, null, $query);
		$replayed = $authorize->invoke(null, $client, null, $query);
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

		$authorize = new \ReflectionMethod(Authorizer::class, 'authorizeWebOauth');
		$result = $authorize->invoke(null, $client, $url, $query);

		$this->assertNull($result);
	}

	#[Group('cli-oauth')]
	#[Test]
	#[TestWith([null], 'no redirect')]
	#[TestWith(['oob'], 'short out-of-band redirect')]
	#[TestWith(['urn:ietf:wg:oauth:2.0:oob'], 'out-of-band redirect')]
	#[TestWith(['urn:ietf:wg:oauth:2.0:oob:auto'], 'automatic out-of-band redirect')]
	public function unsupportedCliOauthRedirectSkipsPrompt(?string $url): void
	{
		$client = $this->createMock(Client::class);
		$redirect = $client->method('getRedirectUri');
		$redirect->willReturn($url);

		$prompt = $client->expects($this->never());
		$prompt->method('createAuthUrl');

		$this->expectOutputString(
			'WARNING: CLI OAuth requires a supported callback URL' . PHP_EOL);

		$result = $this->runCliOauth($client, '', true);

		$this->assertNull($result);
	}

	#[Group('cli-oauth')]
	#[Test]
	#[TestWith([''], 'closed input')]
	#[TestWith([" \t\n"], 'blank code')]
	public function cancelledCliOauthSkipsExchange(string $input): void
	{
		$client = $this->createCliOauthClientMock();
		$exchange = $client->expects($this->never());
		$exchange->method('fetchAccessTokenWithAuthCode');

		$this->expectOutputRegex('/Enter verification code: $/');

		$result = $this->runCliOauth($client, $input, false);

		$this->assertNull($result);
	}

	#[Group('cli-oauth')]
	#[Test]
	#[TestWith([['error' => 'invalid_grant']], 'token response error')]
	#[TestWith([['access_token' => '']], 'empty token')]
	#[TestWith([null, true], 'exchange exception')]
	public function failedCliOauthExchangePreservesTokenFile(
		?array $response,
		bool $throws = false): void
	{
		$client = $this->createCliOauthClientMock();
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

		$previousContents = file_get_contents($this->tokensFilePath);
		$this->expectOutputRegex('/Enter verification code: $/');

		$result = $this->runCliOauth($client, 'test-code', false);
		$actualContents = file_get_contents($this->tokensFilePath);

		$this->assertNull($result);
		$this->assertSame($previousContents, $actualContents);
	}

	public function testDiscoverFail()
	{
		$client = Authorizer::authorize(
			Mode::Discover,
			null,
			null,
			$this->tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			'http://localhost:8000/test.php',
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNull($client);
	}

	public function testDiscoverObjectFail()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::Discover,
			null,
			null,
			$this->tokensFilePath,
			'http://localhost:8000/test.php');

		$this->assertNull($client);
	}

	public function testServiceAccountDirectNoFileOrEnvironementVariableFail()
	{
		$client = Authorizer::authorizeServiceAccount(
			null,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			false);

		$this->assertNull($client);
	}

	public function testServiceAccountNoEnvironementVariableOrFileFail()
	{
		$client = Authorizer::authorize(
			Mode::ServiceAccount,
			null,
			null,
			null,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			null,
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNull($client);
	}

	public function testServiceAccountObjectNoEnvironementVariableOrFileFail()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::ServiceAccount,
			null,
			null,
			null,
			'http://localhost:8000/test.php');

		$this->assertNull($client);
	}

	#[Group('service-account')]
	#[Test]
	public function explicitServiceAccountsAreIsolated(): void
	{
		$firstFile = $this->writeServiceAccountFixture('first-account');
		$secondFile = $this->writeServiceAccountFixture('second-account');

		putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $secondFile);

		$permissions = ['https://www.googleapis.com/auth/drive'];
		$options = ['promptUser' => false, 'showWarnings' => false];

		$first = Authorizer::authorize(
			Mode::Discover,
			null,
			$firstFile,
			null,
			'Test',
			$permissions,
			null,
			$options);

		$actualEnvironmentVariable = getenv('GOOGLE_APPLICATION_CREDENTIALS');
		$this->assertSame($secondFile, $actualEnvironmentVariable);

		putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $firstFile);

		$second = Authorizer::authorizeServiceAccount(
			$secondFile,
			'Test',
			$permissions,
			false);

		$actualEnvironmentVariable = getenv('GOOGLE_APPLICATION_CREDENTIALS');
		$this->assertSame($firstFile, $actualEnvironmentVariable);
		$this->assertInstanceOf(Client::class, $first);
		$this->assertInstanceOf(Client::class, $second);
		$this->assertSame(
			'first-account@example.invalid',
			$first->getConfig('client_email'));
		$this->assertSame(
			'second-account@example.invalid',
			$second->getConfig('client_email'));
	}

	#[Group('service-account')]
	#[Test]
	#[TestWith([null], 'no explicit file')]
	#[TestWith(['missing-account.json'], 'missing explicit file')]
	public function missingServiceAccountUsesEnvironment(?string $path): void
	{
		$file = $this->writeServiceAccountFixture('first-account');
		putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $file);

		$client = Authorizer::authorizeServiceAccount(
			$path,
			'Test',
			['https://www.googleapis.com/auth/drive'],
			false);

		$this->assertInstanceOf(Client::class, $client);

		$usingCredentials = $client->isUsingApplicationDefaultCredentials();
		$actualEnvironmentVariable = getenv('GOOGLE_APPLICATION_CREDENTIALS');

		$this->assertTrue($usingCredentials);
		$this->assertSame($file, $actualEnvironmentVariable);
	}

	#[Group('service-account')]
	#[Test]
	public function malformedExplicitServiceAccountFails(): void
	{
		$environmentFile = $this->writeServiceAccountFixture('first-account');
		$explicitFile = $this->writeServiceAccountFixture('second-account');

		file_put_contents($explicitFile, '{invalid json');
		putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $environmentFile);

		$client = Authorizer::authorizeServiceAccount(
			$explicitFile,
			'Test',
			['https://www.googleapis.com/auth/drive'],
			false);

		$this->assertNull($client);
		$this->assertSame(
			$environmentFile,
			getenv('GOOGLE_APPLICATION_CREDENTIALS'));
	}

	public function testTokensDirectFailNoCredentials()
	{
		$client = Authorizer::authorizeToken(
			null,
			$this->tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			false);

		$this->assertNull($client);
	}

	public function testTokensDirectFailNoTokens()
	{
		$client = Authorizer::authorizeToken(
			$this->credentialsFilePath,
			null,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			false);

		$this->assertNull($client);
	}

	#[Test]
	#[TestWith([false, 0], 'quiet fallback')]
	#[TestWith([true, 2], 'verbose fallback')]
	public function tokenFallbackHonorsShowWarnings(
		bool $showWarnings,
		int $warningCount): void
	{
		// Token mode and CLI fallback both require credentials.
		$warning = 'credentials not found' . PHP_EOL;
		$this->expectOutputString(str_repeat($warning, $warningCount));

		$client = Authorizer::authorize(
			Mode::Token,
			null,
			null,
			$this->tokensFilePath,
			'Test application',
			['email'],
			null,
			['promptUser' => true, 'showWarnings' => $showWarnings]);

		$this->assertNull($client);
	}

	public function testTokensFailNoCredentials()
	{
		$client = Authorizer::authorize(
			Mode::Token,
			null,
			null,
			$this->tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			null,
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNull($client);
	}

	public function testTokensFailNoTokens()
	{
		$client = Authorizer::authorize(
			Mode::Token,
			$this->credentialsFilePath,
			null,
			null,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			null,
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNull($client);
	}

	public function testTokensObjectDirectFailNoCredentials()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorizeToken(
			null,
			$this->tokensFilePath);

		$this->assertNull($client);
	}

	public function testTokensObjectDirectFailNoTokens()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorizeToken(
			$this->credentialsFilePath,
			null);

		$this->assertNull($client);
	}

	public function testTokensObjectFailNoCredentials()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::Token,
			null,
			null,
			$this->tokensFilePath,
			'http://localhost:8000/test.php');

		$this->assertNull($client);
	}

	public function testTokensObjectFailNoTokens()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::Token,
			$this->credentialsFilePath,
			null,
			null,
			'http://localhost:8000/test.php');

		$this->assertNull($client);
	}

	private function createCliOauthClientMock(): Client&MockObject
	{
		$client = $this->createMock(Client::class);
		$redirect = $client->method('getRedirectUri');
		$redirect->willReturn('http://localhost/callback');
		$authorizationUrl = $client->method('createAuthUrl');
		$authorizationUrl->willReturn('https://example.invalid/consent');

		return $client;
	}

	private function runCliOauth(
		Client $client,
		string $input,
		bool $showWarnings): ?object
	{
		$stream = fopen('php://memory', 'r+');
		$this->assertIsResource($stream);

		try
		{
			fwrite($stream, $input);
			rewind($stream);
			$authorize = new \ReflectionMethod(
				Authorizer::class,
				'authorizeCliOauth');
			$result = $authorize->invoke(
				null,
				$client,
				$this->tokensFilePath,
				$showWarnings,
				$stream);
		}
		finally
		{
			fclose($stream);
		}

		return $result;
	}

	private function issueWebOauthTestState(string $callbackUrl): string
	{
		if ($this->webOauthSessionStarted === false)
		{
			session_save_path($this->workingDirectory);
			$this->webOauthSessionStarted = session_start();

			$this->assertTrue($this->webOauthSessionStarted);
		}

		$prepareState = new \ReflectionMethod(
			Authorizer::class,
			'prepareWebOauthState');
		$state = $prepareState->invoke(null, $callbackUrl, null);

		$this->assertIsString($state);

		return $state;
	}

	private function writeLocalTokenFixture(): array
	{
		$tokens =
		[
			'access_token'  => 'local-test-token',
			'refresh_token' => 'local-test-refresh-token',
			'expires_in'    => 3600
		];

		$json = json_encode($tokens, JSON_THROW_ON_ERROR);
		$bytesWritten = file_put_contents('token.json', $json);

		if ($bytesWritten === false)
		{
			throw new \RuntimeException('Cannot write the local token fixture.');
		}

		return $tokens;
	}

	private function writeServiceAccountFixture(string $name): string
	{
		$path = $this->workingDirectory . DIRECTORY_SEPARATOR . $name . '.json';
		$credentials =
		[
			'type'         => 'service_account',
			'client_id'    => $name,
			'client_email' => $name . '@example.invalid',
			'private_key'  => 'test-key-' . $name
		];

		$json = json_encode($credentials, JSON_THROW_ON_ERROR);
		if (file_put_contents($path, $json) === false)
		{
			throw new \RuntimeException('Cannot write the service account fixture.');
		}

		return $path;
	}
}
