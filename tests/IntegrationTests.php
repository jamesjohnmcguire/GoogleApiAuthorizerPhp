<?php

declare(strict_types=1);

namespace DigitalZenWorks\GoogleApiAuthorization\Tests;

use DigitalZenWorks\GoogleApiAuthorization\Authorizer;
use DigitalZenWorks\GoogleApiAuthorization\Mode;

final class IntegrationTests extends AbstractAuthorizationTestCase
{
	private string $credentialsFilePath;

	private string $serviceAccountFilePath;

	private string $tokensFilePath = 'tokens.json';

	protected function setUp(): void
	{
		$credentialsDirectory = getenv('GOOGLEAPIAUTHORIZER_TEST_DIRECTORY');
		if ($credentialsDirectory === false || $credentialsDirectory === '')
		{
			$this->markTestSkipped(
				'Set GOOGLEAPIAUTHORIZER_TEST_DIRECTORY for live tests.');
		}

		$credentialsDirectory = realpath($credentialsDirectory);
		if ($credentialsDirectory === false || !is_dir($credentialsDirectory))
		{
			throw new \RuntimeException('Test credentials directory unavailable.');
		}

		$this->credentialsFilePath = $credentialsDirectory . '/credentials.json';
		$this->serviceAccountFilePath =
			$credentialsDirectory . '/ServiceAccount.json';
		$originalTokensPath = $credentialsDirectory . '/tokens.json';

		$fixturePaths =
		[
			$this->credentialsFilePath,
			$this->serviceAccountFilePath,
			$originalTokensPath
		];
		foreach ($fixturePaths as $fixturePath)
		{
			if (!is_file($fixturePath) || !is_readable($fixturePath))
			{
				throw new \RuntimeException(
					'Missing test fixture ' .
					basename($fixturePath));
			}
		}

		parent::setUp();

		if (!copy($originalTokensPath, $this->tokensFilePath))
		{
			throw new \RuntimeException('Cannot copy the live test token fixture.');
		}
	}

	public function testDiscoverAllFilesNoEnvironmentVariableSuccess()
	{
		$client = Authorizer::authorize(
			Mode::Discover,
			$this->credentialsFilePath,
			$this->serviceAccountFilePath,
			$this->tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			'http://localhost:8000/test.php',
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testDiscoverAllFilesSuccess()
	{
		$client = Authorizer::authorize(
			Mode::Discover,
			$this->credentialsFilePath,
			$this->serviceAccountFilePath,
			$this->tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			'http://localhost:8000/test.php',
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testDiscoverCredentialsFilesSuccess()
	{
		$client = Authorizer::authorize(
			Mode::Discover,
			$this->credentialsFilePath,
			null,
			$this->tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			'http://localhost:8000/test.php',
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testDiscoveryObjectCredentialsFilesSuccess()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::Discover,
			$this->credentialsFilePath,
			null,
			$this->tokensFilePath,
			'http://localhost:8000/test.php');

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testDiscoveryObjectServiceAccountEnvironmentVariableSuccess()
	{
		$serviceAccountFilePath = realpath($this->serviceAccountFilePath);
		$environmentVariable = 'GOOGLE_APPLICATION_CREDENTIALS=' .
			$serviceAccountFilePath;
		putenv($environmentVariable);

		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::Discover,
			null,
			null,
			null,
			'http://localhost:8000/test.php');

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testDiscoveryObjectServiceAccountFileSuccess()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::Discover,
			null,
			$this->serviceAccountFilePath,
			null,
			'http://localhost:8000/test.php');

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testDiscoveryObjectSuccess()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::Discover,
			$this->credentialsFilePath,
			$this->serviceAccountFilePath,
			$this->tokensFilePath,
			'http://localhost:8000/test.php');

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testDiscoveryObjectTokensSuccess()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::Discover,
			$this->credentialsFilePath,
			null,
			$this->tokensFilePath,
			'http://localhost:8000/test.php');

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testDiscoverServiceAccountFileNoEnvironmentVariableSuccess()
	{
		$client = Authorizer::authorize(
			Mode::Discover,
			null,
			$this->serviceAccountFilePath,
			null,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			'http://localhost:8000/test.php',
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testDiscoverServiceAccountEnvironmentVariableSuccess()
	{
		$serviceAccountFilePath = realpath($this->serviceAccountFilePath);
		$environmentVariable = 'GOOGLE_APPLICATION_CREDENTIALS=' .
			$serviceAccountFilePath;
		putenv($environmentVariable);

		$client = Authorizer::authorize(
			Mode::Discover,
			null,
			null,
			null,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			'http://localhost:8000/test.php',
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testDiscoverServiceAccountFileSuccess()
	{
		$client = Authorizer::authorize(
			Mode::Discover,
			null,
			$this->serviceAccountFilePath,
			null,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			'http://localhost:8000/test.php',
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testDiscoverTokensSuccess()
	{
		$client = Authorizer::authorize(
			Mode::Discover,
			$this->credentialsFilePath,
			null,
			$this->tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			'http://localhost:8000/test.php',
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testServiceAccountDirectEnvironmentVariableSuccess()
	{
		$serviceAccountFilePath = realpath($this->serviceAccountFilePath);
		$environmentVariable = 'GOOGLE_APPLICATION_CREDENTIALS=' .
			$serviceAccountFilePath;
		putenv($environmentVariable);

		$client = Authorizer::authorizeServiceAccount(
			null,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			false);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testServiceAccountDirectFileSuccess()
	{
		$client = Authorizer::authorizeServiceAccount(
			$this->serviceAccountFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			false);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testServiceAccountEnvironmentVariableSuccess()
	{
		$serviceAccountFilePath = realpath($this->serviceAccountFilePath);
		$environmentVariable = 'GOOGLE_APPLICATION_CREDENTIALS=' .
			$serviceAccountFilePath;
		putenv($environmentVariable);

		$client = Authorizer::authorize(
			Mode::ServiceAccount,
			null,
			null,
			null,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			null,
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testServiceAccountFileSuccess()
	{
		$client = Authorizer::authorize(
			Mode::ServiceAccount,
			null,
			$this->serviceAccountFilePath,
			null,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			null,
			['promptUser' => false, 'showWarnings' => false]);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testServiceAccountObjectEnvironementVariableSuccess()
	{
		$serviceAccountFilePath = realpath($this->serviceAccountFilePath);
		$environmentVariable = 'GOOGLE_APPLICATION_CREDENTIALS=' .
			$serviceAccountFilePath;
		putenv($environmentVariable);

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

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testServiceAccountObjectFileSuccess()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::ServiceAccount,
			null,
			$this->serviceAccountFilePath,
			null,
			'http://localhost:8000/test.php');

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testTokensDirectSuccess()
	{
		$client = Authorizer::authorizeToken(
			$this->credentialsFilePath,
			$this->tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			false);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testTokensObjectDirectSuccess()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorizeToken(
			$this->credentialsFilePath,
			$this->tokensFilePath);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testTokensObjectSuccess()
	{
		$authorizer = new Authorizer(
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::Token,
			$this->credentialsFilePath,
			null,
			$this->tokensFilePath,
			'http://localhost:8000/test.php');

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	public function testTokensSuccess()
	{
		$client = Authorizer::authorize(
			Mode::Token,
			$this->credentialsFilePath,
			null,
			$this->tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive']);

		$this->assertNotNull($client);

		$this->assertGoogleAbout($client);
	}

	private function assertGoogleAbout($client)
	{
		$service = new \Google_Service_Drive($client);
		$about = $service->about;

		$options =
		[
			'fields'      => 'storageQuota',
			'prettyPrint' => true
		];

		$response = $about->get($options);
		$this->assertNotNull($response);

		$this->assertInstanceOf('Google\Service\Drive\About', $response);
	}
}
