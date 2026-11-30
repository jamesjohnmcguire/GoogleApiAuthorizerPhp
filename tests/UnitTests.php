<?php

declare(strict_types=1);

namespace DigitalZenWorks\GoogleApiAuthorization\Tests;

use DigitalZenWorks\GoogleApiAuthorization\Authorizer;
use DigitalZenWorks\GoogleApiAuthorization\Mode;
use Google\Client;

final class UnitTests extends AbstractAuthorizationTestCase
{
	private string $credentialsFilePath = 'credentials.json';

	private string $tokensFilePath = 'tokens.json';

	private array $tokens = ['access_token' => 'test-token'];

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

	public function testSanityCheck(): void
	{
		$this->assertTrue(true);
	}

	public function testTokenFileConfiguresClient(): void
	{
		$client = Authorizer::authorizeToken(
			$this->credentialsFilePath,
			$this->tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			false);

		$this->assertInstanceOf(Client::class, $client);
		$this->assertSame($this->tokens, $client->getAccessToken());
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
}
