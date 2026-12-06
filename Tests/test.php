<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use DigitalZenWorks\GoogleApiAuthorization\Authorizer;
use DigitalZenWorks\GoogleApiAuthorization\Mode;
use Google\Client;
use Google\Service\Drive;

function TestDiscover(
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

	CheckDriveClient($client);
}

function TestOauth(?string $credentialsFilePath) : void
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

	CheckDriveClient($client);
}

function TestRawRequestUser() : void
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
		
			if (array_key_exists('error', $accessToken))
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
		
				CheckDriveClient($client);
			}
		}
	}
}

function TestRequestUser(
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

	CheckDriveClient($client);
}

function TestServiceAccount(?string $serviceAccountFilePath) : void
{
	$client = Authorizer::authorize(
		Mode::ServiceAccount,
		null,
		$serviceAccountFilePath,
		null,
		'Google Drive API File Uploader',
		['https://www.googleapis.com/auth/drive']);

	CheckDriveClient($client);
}

function TestTokens(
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

	CheckDriveClient($client);
}

function CheckDriveClient(?object $client): void
{
	if ($client instanceof Client)
	{
		$service = new Drive($client);
		$about = $service->about;

		$options =
		[
			'fields' => 'storageQuota',
			'prettyPrint' => true
		];

		$response = $about->get($options);
		if ($response !== null)
		{
			echo 'Client seems valid' . PHP_EOL;
		}
	}
}

function ReadArgument(mixed $arguments, mixed $key): ?string
{
	$item = null;

	if ($arguments !== null && array_key_exists($key, $arguments))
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
		TestDiscover(
			$credentialsFilePath,
			$serviceAccountFilePath,
			$tokensFilePath);
		echo PHP_EOL . 'TestDiscover finished' . PHP_EOL;
		break;
	case 'oauth':
		TestOauth($credentialsFilePath);
		break;
	case 'request':
		TestRequestUser($credentialsFilePath, $tokensFilePath);
		break;
	case 'service':
		TestServiceAccount($serviceAccountFilePath);
		break;
	case 'tokens':
		TestTokens($credentialsFilePath, $tokensFilePath);
		break;
	default:
		break;
}
