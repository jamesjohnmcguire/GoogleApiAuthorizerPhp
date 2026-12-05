<?php

declare(strict_types=1);

namespace DigitalZenWorks\GoogleApiAuthorization\Tests;

use PHPUnit\Framework\TestCase;

abstract class AbstractAuthorizationTestCase extends TestCase
{
	protected string $workingDirectory;

	private string $originalDirectory;

	private string|false $originalCredentials;

	protected function setUp(): void
	{
		$originalDirectory = getcwd();
		if ($originalDirectory === false)
		{
			throw new \RuntimeException('Cannot determine the working directory.');
		}

		$this->originalDirectory = $originalDirectory;
		$this->originalCredentials =
			getenv('GOOGLE_APPLICATION_CREDENTIALS', true);
		$workingDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR .
			'google-api-authorizer-' . bin2hex(random_bytes(16));
		if (!mkdir($workingDirectory, 0700))
		{
			throw new \RuntimeException('Cannot create the test directory.');
		}

		$this->workingDirectory = $workingDirectory;
		if (!chdir($this->workingDirectory))
		{
			throw new \RuntimeException('Cannot enter the test directory.');
		}

		putenv('GOOGLE_APPLICATION_CREDENTIALS');
	}

	protected function tearDown(): void
	{
		if (isset($this->originalDirectory) === true)
		{
			chdir($this->originalDirectory);

			$environmentVariable = 'GOOGLE_APPLICATION_CREDENTIALS';
			if ($this->originalCredentials !== false)
			{
				$environmentVariable .= '=' . $this->originalCredentials;
			}

			putenv($environmentVariable);
		}

		if (isset($this->workingDirectory) === true &&
			is_dir($this->workingDirectory) === true)
		{
			$fixtureNames =
			[
				'credentials.json',
				'tokens.json',
				'token.json',
				'first-account.json',
				'second-account.json'
			];

			foreach ($fixtureNames as $fixtureName)
			{
				$fixturePath = $this->workingDirectory . DIRECTORY_SEPARATOR .
					$fixtureName;
				if (is_file($fixturePath) === true)
				{
					unlink($fixturePath);
				}
			}

			rmdir($this->workingDirectory);
		}
	}
}
