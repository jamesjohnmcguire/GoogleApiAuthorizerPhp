<?php

declare(strict_types=1);

use DigitalZenWorks\GoogleApiAuthorization\DesktopOAuth;
use DigitalZenWorks\GoogleApiAuthorization\GoogleClientFactory;
use DigitalZenWorks\GoogleApiAuthorization\OAuthTokens;
use Google\Service\Drive;

if (PHP_SAPI !== 'cli')
{
	exit(1);
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

$fixtureDirectory = getenv('GOOGLEAPIAUTHORIZER_TEST_DIRECTORY');
if ($fixtureDirectory === false || is_dir($fixtureDirectory) === false)
{
	fwrite(STDERR, 'Set GOOGLEAPIAUTHORIZER_TEST_DIRECTORY to the live fixture directory.' . PHP_EOL);
	exit(1);
}

$credentialsPath = $fixtureDirectory . '/credentials.json';
if (is_file($credentialsPath) === false || is_readable($credentialsPath) === false)
{
	fwrite(STDERR, 'The fixture directory needs a readable credentials.json.' . PHP_EOL);
	exit(1);
}

$credentials = null;
$contents = file_get_contents($credentialsPath);
if ($contents !== false)
{
	$credentials = json_decode($contents, true);
}

if (isset($credentials['installed']) === false)
{
	fwrite(STDERR, 'credentials.json must contain Google Desktop OAuth credentials.' . PHP_EOL);
	exit(1);
}

try
{
	$client = GoogleClientFactory::create(
		$credentials,
		'Google Drive API File Uploader',
		[Drive::DRIVE_FILE],
		true,
		false);
	if ($client === null)
	{
		fwrite(STDERR, 'Could not configure the Google OAuth client.' . PHP_EOL);
		exit(1);
	}

	$response = DesktopOAuth::requestTokens($client, waitSeconds: 360);
	$tokens = OAuthTokens::getValidAccessToken($response);
	$refreshToken = $tokens['refresh_token'] ?? null;
	if ($tokens === null || is_string($refreshToken) === false || $refreshToken === '')
	{
		fwrite(STDERR, 'Consent did not return a usable refresh token.' . PHP_EOL);
		exit(1);
	}

	$response = $client->fetchAccessTokenWithRefreshToken($refreshToken);
	$refreshedTokens = OAuthTokens::getValidAccessToken($response);
	if ($refreshedTokens === null)
	{
		fwrite(STDERR, 'Google rejected the new refresh token.' . PHP_EOL);
		exit(1);
	}

	$drive = new Drive($client);
	$drive->about->get(['fields' => 'storageQuota']);

	$tokensPath = $fixtureDirectory . '/tokens.json';
	if (OAuthTokens::saveTokenFile($tokensPath, $refreshedTokens + $tokens) === false)
	{
		fwrite(STDERR, 'Could not save tokens.json.' . PHP_EOL);
		exit(1);
	}
}
catch (Throwable $exception)
{
	fwrite(STDERR, 'OAuth fixture renewal failed (' . get_class($exception) . ').' . PHP_EOL);
	exit(1);
}

echo 'Google Drive access verified and tokens.json renewed.' . PHP_EOL;
