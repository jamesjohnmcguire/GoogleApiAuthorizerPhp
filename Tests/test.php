<?php

declare(strict_types=1);

// phpcs:disable PSR1.Files.SideEffects.FoundWithSymbols

require_once dirname(__DIR__) . '/vendor/autoload.php';

use DigitalZenWorks\GoogleApiAuthorization\Authorizer;
use DigitalZenWorks\GoogleApiAuthorization\Mode;
use Google\Client;
use Google\Service\Drive;

// phpcs:disable Squiz.Functions.GlobalFunction.Found

function testDiscover(
	?string $credentialsFilePath,
	?string $serviceAccountFilePath,
	?string $tokensFilePath) : void
{
	$client = Authorizer::authorize(
		Mode::Discover,
		$credentialsFilePath ?? 'credentials.json',
		$serviceAccountFilePath,
		$tokensFilePath ?? 'tokens.json',
		'Google Drive API File Uploader',
		['https://www.googleapis.com/auth/drive'],
		'http://localhost:8000/test.php');

	checkDriveClient($client);
}

function testOauth(?string $credentialsFilePath) : void
{
	$client = null;

	echo 'Testing OAuth...' . PHP_EOL;

	if (PHP_SAPI === 'cli')
	{
		echo 'WARNING: OAuth redirecting only works on the web' . PHP_EOL;
	}
	else
	{
		$client = Authorizer::authorize(
			Mode::OAuth,
			$credentialsFilePath ?? 'credentials.json',
			null,
			null,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			'http://localhost:8000/test.php');
	}

	checkDriveClient($client);
}

function testRawRequestUser() : void
{
	$client = new Client();

	$client->setAccessType('offline');
	$client->setApplicationName('Google Drive API File Uploader');
	$client->setPrompt('select_account consent');

	$client->addScope('https://www.googleapis.com/auth/drive');

	$credentialFile = __DIR__ . '/credentials.json';

	$client->setAuthConfig($credentialFile);

	$authorizationUrl = $client->createAuthUrl();

	echo 'Open the following link in your browser:' . PHP_EOL;
	echo $authorizationUrl . PHP_EOL;
	echo 'Enter verification code: ';

	$authorizationCode = fgets(STDIN);
	if ($authorizationCode !== false)
	{
		$authorizationCode = trim($authorizationCode);
		if ($authorizationCode === '')
		{
		echo 'ACCESS TOKEN is empty';
		}
		else
		{
			$accessToken = $client->fetchAccessTokenWithAuthCode($authorizationCode);
			echo 'ACCESS TOKEN: ' . PHP_EOL;
			print_r($accessToken);
			echo PHP_EOL;

			$exists = array_key_exists('error', $accessToken);
			if (true === $exists)
			{
				echo 'ERROR:' . PHP_EOL;
			}
			else
			{
				$client->setAccessToken($accessToken);
		
				$json = json_encode($accessToken, JSON_THROW_ON_ERROR);
				$credentialsFile = 'cretentials_new.json';
				echo 'Saving to file: ' . $credentialsFile . PHP_EOL;
				file_put_contents($credentialsFile, $json);
		
				checkDriveClient($client);
			}
		}
	}
}

function testRequestUser(
	?string $credentialsFilePath,
	?string $tokensFilePath) : void
{
	$client = Authorizer::authorize(
		Mode::Request,
		$credentialsFilePath ?? 'credentials.json',
		null,
		$tokensFilePath ?? 'tokens.json',
		'Google Drive API File Uploader',
		['https://www.googleapis.com/auth/drive']);

	checkDriveClient($client);
}

function testServiceAccount(?string $serviceAccountFilePath) : void
{
	$client = Authorizer::authorize(
		Mode::ServiceAccount,
		null,
		$serviceAccountFilePath,
		null,
		'Google Drive API File Uploader',
		['https://www.googleapis.com/auth/drive']);

	checkDriveClient($client);
}

function testTokens(
	?string $credentialsFilePath,
	?string $tokensFilePath) : void
{
	echo 'Testing Tokens...' . PHP_EOL;

	$client = Authorizer::authorize(
		Mode::Token,
		$credentialsFilePath,
		null,
		$tokensFilePath,
		'Google Drive API File Uploader',
		['https://www.googleapis.com/auth/drive']);

	checkDriveClient($client);
}

function checkDriveClient(?object $client): void
{
	if ($client instanceof Client)
	{
		$service = new Drive($client);
		$about = $service->about;

		$options =
		[
			'fields'      => 'storageQuota',
			'prettyPrint' => true
		];

		$response = $about->get($options);
		if ($response !== null)
		{
			echo 'Client seems valid' . PHP_EOL;
		}
	}
}

function readArgument(mixed $arguments, mixed $key): ?string
{
	$item = null;

	$exists = array_key_exists($key, $arguments);

	if ($arguments !== null && true === $exists)
	{
		$item = $arguments[$key];
	}

	return $item;
}

if (PHP_SAPI === 'cli')
{
	if (!isset($argv))
	{
		$argv = null;
	}

	$command = readArgument($argv, 1);
	$credentialsFilePath = readArgument($argv, 2);
	$serviceAccountFilePath = readArgument($argv, 3);
	$tokensFilePath = readArgument($argv, 4);
}
else
{
	$command = readArgument($_GET, 'command');
	$credentialsFilePath = readArgument($_GET, 'credentials');
	$serviceAccountFilePath = readArgument($_GET, 'service');
	$tokensFilePath = readArgument($_GET, 'tokens');
}

switch ($command)
{
	case 'discover':
		testDiscover(
			$credentialsFilePath,
			$serviceAccountFilePath,
			$tokensFilePath);
		echo PHP_EOL . 'TestDiscover finished' . PHP_EOL;
		break;
	case 'oauth':
		testOauth($credentialsFilePath);
		break;
	case 'request':
		testRequestUser($credentialsFilePath, $tokensFilePath);
		break;
	case 'service':
		testServiceAccount($serviceAccountFilePath);
		break;
	case 'tokens':
		testTokens($credentialsFilePath, $tokensFilePath);
		break;
	default:
		// There is no default.
		break;
}
