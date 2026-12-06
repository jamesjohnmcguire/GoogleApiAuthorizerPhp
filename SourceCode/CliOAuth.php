<?php

/**
 * Google API Authorization Library
 *
 * Description: Google API Authorization Library.
 * Version:     1.1.0
 * Author:      James John McGuire
 * Author URI:  http://www.digitalzenworks.com/
 * PHP version  8.1.1

 * @category  PHP
 * @package   GoogleApiAuthorization
 * @author    James John McGuire <jamesjohnmcguire@gmail.com>
 * @copyright 2022 James John McGuire <jamesjohnmcguire@gmail.com>
 * @license   MIT https://opensource.org/licenses/MIT
 * @version   1.1.0
 * @link      https://github.com/jamesjohnmcguire/GoogleApiAuthorizationPhp
 */

declare(strict_types=1);

namespace DigitalZenWorks\GoogleApiAuthorization;

/**
 * Internal helper for terminal OAuth consent and token handling.
 */
final class CliOAuth
{
	/**
	 * Read a CLI consent result and persist a successful token exchange.
	 *
	 * @param \Google\Client $client         The configured Google client.
	 * @param string|null    $tokensFilePath The destination token file.
	 * @param boolean        $showWarnings   Whether to report failures.
	 * @param resource       $input          The stream supplying the code.
	 *
	 * @return ?object
	 */
	public static function authorize(
		\Google\Client $client,
		?string $tokensFilePath,
		bool $showWarnings,
		$input): ?object
	{
		$authorizedClient = null;
		$warning = 'WARNING: CLI OAuth authorization failed';
		$redirectUri = $client->getRedirectUri();
		$hasSupportedRedirect = self::hasCliOauthRedirect($redirectUri);

		if ($hasSupportedRedirect === true)
		{
			try
			{
				$authorizationUrl = $client->createAuthUrl();
				$authorizationCode = self::promptForAuthorizationCodeCli(
					$authorizationUrl, $input);

				if ($authorizationCode !== null)
				{
					$response = $client->fetchAccessTokenWithAuthCode(
						$authorizationCode);
					$accessToken = OAuthTokens::getValidAccessToken($response);

					if ($accessToken !== null)
					{
						$authorizedClient = self::setAccessToken(
							$client,
							$accessToken,
							$tokensFilePath,
							$showWarnings);
					}
				}
			}
			catch (\Exception)
			{
				if ($showWarnings === true)
				{
					echo $warning . PHP_EOL;
				}

				return null;
			}
		}
		else
		{
			$warning = 'WARNING: CLI OAuth requires a supported callback URL';
		}

		if ($authorizedClient === null && $showWarnings === true)
		{
			echo $warning . PHP_EOL;
		}

		return $authorizedClient;
	}

	/**
	 * Check for a configured redirect that Google has not retired.
	 *
	 * @param mixed $redirectUri The redirect URI configured on the client.
	 *
	 * @return boolean
	 */
	private static function hasCliOauthRedirect(mixed $redirectUri): bool
	{
		$isSupported = false;
		$isString = is_string($redirectUri);

		if ($isString === true && $redirectUri !== '')
		{
			$retiredRedirects =
			[
				'oob',
				'urn:ietf:wg:oauth:2.0:oob',
				'urn:ietf:wg:oauth:2.0:oob:auto'
			];
			$normalizedUri = strtolower($redirectUri);
			$isRetired = in_array($normalizedUri, $retiredRedirects, true);
			$isSupported = !$isRetired;
		}

		return $isSupported;
	}

	/**
	 * Prompt for a code in the terminal.
	 *
	 * @param string   $authorizationUrl The URL for consent.
	 * @param resource $input            The stream supplying the code.
	 *
	 * @return ?string
	 */
	private static function promptForAuthorizationCodeCli(
		string $authorizationUrl,
		$input): ?string
	{
		echo 'Open the following link in your browser:' . PHP_EOL;
		echo $authorizationUrl . PHP_EOL;
		echo 'Enter verification code: ';
		$code = null;
		$line = fgets($input);

		if ($line !== false)
		{
			$candidate = trim($line, " \n\r\t\v\x00");

			if ($candidate !== '')
			{
				$code = $candidate;
			}
		}

		return $code;
	}

	/**
	 * Apply validated OAuth tokens & save them when a destination is supplied.
	 *
	 * @param \Google\Client $client         The client object.
	 * @param array          $tokens         The validated token response.
	 * @param string|null    $tokensFilePath The destination token file.
	 * @param boolean        $showWarnings   Whether to report write failures.
	 *
	 * @return \Google\Client
	 */
	public static function setAccessToken(
		\Google\Client $client,
		array $tokens,
		?string $tokensFilePath,
		bool $showWarnings): \Google\Client
	{
		$client->setAccessToken($tokens);
		$hasTokenPath = !empty($tokensFilePath);

		if ($hasTokenPath === true)
		{
			$saved = OAuthTokens::saveTokenFile($tokensFilePath, $tokens);

			if ($saved === false && $showWarnings === true)
			{
				echo 'WARNING: Could not save token file - ' .
					$tokensFilePath . PHP_EOL;
			}
		}

		return $client;
	}
}
