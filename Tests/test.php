<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use DigitalZenWorks\GoogleApiAuthorization\Authorizer;
use DigitalZenWorks\GoogleApiAuthorization\Mode;
use Google\Client;
use Google\Service\Drive;

function TestDiscover()
{
	$client = GoogleAuthorization::authorize(
		Mode::Discover,
		'',
		'credentials.json',
		'tokens.json',
		'Google Drive API File Uploader',
		['https://www.googleapis.com/auth/drive'],
		'http://localhost:8000/test.php');

	CheckDriveClient($client);
}

function TestOauth()
{
	$client = null;

	echo 'Testing OAutho...' . PHP_EOL;

	if (PHP_SAPI === 'cli')
	{
		echo 'WARNING: OAuth redirecting only works on the web' . PHP_EOL;
	}
	else
	{
		$client = GoogleAuthorization::authorize(
			Mode::OAuth,
			'',
			'credentials.json',
			'tokens.json',
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			'http://localhost:8000/test.php');
	}

	CheckDriveClient($client);
}

function TestRawRequestUser()
{
	$client = new Google_Client();

	$client->setAccessType('offline');
	$client->setApplicationName('Google Drive API File Uploader');
	$client->setPrompt('select_account consent');

	$client->addScope("https://www.googleapis.com/auth/drive");

	$credentialFile = __DIR__ . '/credentials.json';

	$client->setAuthConfig($credentialFile);

	$authorizationUrl = $client->createAuthUrl();

	echo 'Open the following link in your browser:' . PHP_EOL;
	echo $authorizationUrl . PHP_EOL;
	echo 'Enter verification code: ';

	$authorizationCode = fgets(STDIN);
	$$authorizationCode = trim($authorizationCode);
	echo $authorizationCode . PHP_EOL;

	$accessToken = $client->fetchAccessTokenWithAuthCode($authorizationCode);
	echo "ACCESS TOKEN: " . PHP_EOL;
	print_r($accessToken);
	echo PHP_EOL;

	if (array_key_exists('error', $accessToken))
	{
		echo "ERROR:" . PHP_EOL;
	}
	else
	{
		$client->setAccessToken($accessToken);
		
		$json =  json_encode($accessToken);
		$credentialsFile = 'cretentials_new.json';
		echo "Saving to file: " . $credentialsFile . PHP_EOL;
		file_put_contents($credentialsFile, $json);

		CheckDriveClient($client);
	}
}

function TestRequestUser()
{
	$client = GoogleAuthorization::authorize(
		Mode::Request,
		'',
		'credentials.json',
		'tokens.json',
		'Google Drive API File Uploader',
		['https://www.googleapis.com/auth/drive']);

	CheckDriveClient($client);
}

function TestServiceAccount()
{
	$client = GoogleAuthorization::authorize(
		Mode::ServiceAccount,
		'',
		null,
		'',
		'Google Drive API File Uploader',
		['https://www.googleapis.com/auth/drive']);

	CheckDriveClient($client);
}

function TestTokens($credentialsFilePath)
{
	echo 'Testing Tokens...' . PHP_EOL;

	$client = GoogleAuthorization::authorize(
		Mode::Token,
		$credentialsFilePath,
		null,
		null,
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

$command = null;
$credentialsFilePath = null;
$serviceAccountFilePath = null;
$tokensFilePath = null;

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
		TestDiscover();
		echo PHP_EOL . 'TestDiscover finished' . PHP_EOL;
		break;
	case 'oauth':
		TestOauth();
		break;
	case 'request':
		TestRequestUser();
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
