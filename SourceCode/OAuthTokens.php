<?php

/**
 * Google API Authorization Library
 *
 * Description: Google API Authorization Library.
 * Version:     2.0.0
 * Author:      James John McGuire
 * Author URI:  http://www.digitalzenworks.com/
 * PHP version  8.1.1

 * @category  PHP
 * @package   GoogleApiAuthorization
 * @author    James John McGuire <jamesjohnmcguire@gmail.com>
 * @copyright 2022 - 2026 James John McGuire <jamesjohnmcguire@gmail.com>
 * @license   MIT https://opensource.org/licenses/MIT
 * @version   2.0.0
 * @link      https://github.com/jamesjohnmcguire/GoogleApiAuthorizationPhp
 */

declare(strict_types=1);

namespace DigitalZenWorks\GoogleApiAuthorization;

/**
 * Internal helper for validating and storing OAuth tokens.
 */
final class OAuthTokens
{
	/**
	 * Load the OAuth tokens from the selected file.
	 *
	 * @param string  $tokensFilePath The tokens json file.
	 * @param boolean $showWarnings   Indicates whether to output warnings.
	 *
	 * @return ?array
	 */
	public static function readTokenFile(
		string $tokensFilePath,
		bool $showWarnings): ?array
	{
		$tokenData = null;
		$isFile = is_file($tokensFilePath);
		$isReadable = is_readable($tokensFilePath);

		if ($isFile === true && $isReadable === true)
		{
			$fileContents = file_get_contents($tokensFilePath);

			if ($fileContents !== false)
			{
				$tokenData = json_decode($fileContents, true);
			}
		}

		$accessToken = self::getValidAccessToken($tokenData);

		if ($accessToken === null && $showWarnings === true)
		{
			$warning = 'WARNING: invalid or unreadable token file - ';

			if ($isFile === false)
			{
				$warning = 'WARNING: token file doesn\'t exist - ';
			}

			echo $warning . $tokensFilePath . PHP_EOL;
		}

		return $accessToken;
	}

	/**
	 * Return a token response if it contains a usable access token.
	 *
	 * @param mixed $tokenData The decoded token response.
	 *
	 * @return ?array
	 */
	public static function getValidAccessToken(mixed $tokenData): ?array
	{
		$accessToken = null;
		$isArray = is_array($tokenData);

		if ($isArray === true)
		{
			$tokenValue = $tokenData['access_token'] ?? null;
			$isStringToken = is_string($tokenValue);
			$hasError = array_key_exists('error', $tokenData);

			if ($isStringToken === true && $tokenValue !== '' &&
				$hasError === false)
			{
				$accessToken = $tokenData;
			}
		}

		return $accessToken;
	}

	// The caller reports filesystem failures through showWarnings.
	// phpcs:disable Generic.PHP.NoSilencedErrors
	/**
	 * Save a complete token response before replacing the destination file.
	 *
	 * @param string $tokensFilePath The destination file.
	 * @param array  $tokens         The token response.
	 *
	 * @return boolean
	 */
	public static function saveTokenFile(
		string $tokensFilePath,
		array $tokens): bool
	{
		$saved = false;
		$temporaryPath = false;
		$json = json_encode($tokens);
		$directory = realpath(dirname($tokensFilePath));

		if ($json !== false && $directory !== false)
		{
			$temporaryPath = @tempnam($directory, '.ga');
		}

		if ($temporaryPath !== false)
		{
			try
			{
				$temporaryDirectory = realpath(dirname($temporaryPath));

				if ($temporaryDirectory === $directory)
				{
					$expectedBytes = strlen($json);
					$bytesWritten = @file_put_contents($temporaryPath, $json);

					if ($bytesWritten === $expectedBytes)
					{
						$saved = @rename($temporaryPath, $tokensFilePath);
					}
				}
			}
			finally
			{
				if ($saved === false)
				{
					@unlink($temporaryPath);
				}
			}
		}

		return $saved;
	}
	// phpcs:enable Generic.PHP.NoSilencedErrors
}
