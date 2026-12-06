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
 * Internal helper for browser OAuth redirects and callbacks.
 */
final class WebOAuth
{
	/**
	 * Set up the Google client and handle browser OAuth.
	 *
	 * @param string  $credentialsFilePath The standard project credentials json
	 *                                     file.
	 * @param string  $name                The name of the project requesting
	 *                                     authorization.
	 * @param array   $scopes              The requested scopes of the project.
	 * @param string  $redirectUrl         The URL which the authorization will
	 *                                     complete to.
	 * @param boolean $showWarnings        Indicates whether to output warnings
	 *                                     or not.
	 *
	 * @return ?object
	 */
	public static function authorizeFromCredentials(
		?string $credentialsFilePath,
		?string $name,
		?array $scopes,
		?string $redirectUrl,
		bool $showWarnings): ?object
	{
		$client = null;

		if (PHP_SAPI === 'cli')
		{
			if ($showWarnings === true)
			{
				echo 'WARNING: OAuth redirecting not supported ' .
					'on the command line' . PHP_EOL;
			}
		}
		else
		{
			$warning = 'WARNING: Web OAuth authorization failed';
			$credentialsPath = $credentialsFilePath ?? '';
			$isFile = is_file($credentialsPath);
			$isReadable = is_readable($credentialsPath);

			if ($isFile === true && $isReadable === true)
			{
				try
				{
					$client = GoogleClientFactory::create(
						$credentialsPath,
						$name ?? '',
						$scopes ?? [],
						true,
						false);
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

			$client = self::authorize($client, $redirectUrl, $_GET);

			if ($client === null && $showWarnings === true)
			{
				echo $warning . PHP_EOL;
			}
		}

		return $client;
	}

	/**
	 * Start web OAuth or exchange a callback code for an access token.
	 *
	 * @param \Google\Client $client      The configured Google client.
	 * @param string         $redirectUrl The optional callback URL override.
	 * @param array          $query       The browser request parameters.
	 *
	 * @return ?object
	 */
	public static function authorize(
		?\Google\Client $client,
		?string $redirectUrl,
		array $query): ?object
	{
		$authorizedClient = null;

		if ($client !== null)
		{
			$callbackUrl = $redirectUrl ?? $client->getRedirectUri();
			$validUrl = filter_var($callbackUrl, FILTER_VALIDATE_URL);
			$isHttp = false;

			if ($validUrl !== false)
			{
				$scheme = parse_url($validUrl, PHP_URL_SCHEME);
				$isStringScheme = is_string($scheme);

				if ($isStringScheme === true)
				{
					$normalizedScheme = strtolower($scheme);
					$isHttp = in_array($normalizedScheme, ['http', 'https'], true);
				}
			}

			if ($validUrl !== false && $isHttp === true)
			{
				try
				{
					$client->setRedirectUri($validUrl);
					$hasCode = array_key_exists('code', $query);
					$hasError = array_key_exists('error', $query);
					$hasState = array_key_exists('state', $query);

					if ($hasCode === true || $hasError === true ||
						$hasState === true)
					{
						$authorizedClient = self::handleWebOauthCallback(
							$client,
							$validUrl,
							$query);
					}
					else
					{
						$authorizedClient =
							self::redirectWebOauth($client, $validUrl);
					}
				}
				catch (\Exception)
				{
					return null;
				}
			}
		}

		return $authorizedClient;
	}

	/**
	 * Redirect to Google with a state value stored in the browser session.
	 *
	 * @param \Google\Client $client      The configured Google client.
	 * @param string         $callbackUrl The callback URL.
	 *
	 * @return ?object
	 */
	private static function redirectWebOauth(
		\Google\Client $client,
		string $callbackUrl): ?object
	{
		$redirectedClient = null;
		$headersSent = headers_sent();

		if ($headersSent === false)
		{
			$state = WebOAuthState::prepare($callbackUrl, null);

			if ($state !== null)
			{
				$client->setState($state);
				$authorizationUrl = $client->createAuthUrl();
				header('Location: ' . $authorizationUrl);
				$redirectedClient = $client;
			}
		}

		return $redirectedClient;
	}

	/**
	 * Consume the state before processing a browser callback.
	 *
	 * @param \Google\Client $client      The configured Google client.
	 * @param string         $callbackUrl The callback URL.
	 * @param array          $query       The browser request parameters.
	 *
	 * @return ?object
	 */
	private static function handleWebOauthCallback(
		\Google\Client $client,
		string $callbackUrl,
		array $query): ?object
	{
		$authorizedClient = null;
		$receivedState = $query['state'] ?? null;
		$isStringState = is_string($receivedState);

		if ($isStringState === true && $receivedState !== '')
		{
			$state = WebOAuthState::prepare($callbackUrl, $receivedState);
			$hasError = array_key_exists('error', $query);

			if ($state !== null && $hasError === false)
			{
				$code = $query['code'] ?? null;
				$authorizedClient = self::exchangeWebOauthCode($client, $code);
			}
		}

		return $authorizedClient;
	}

	/**
	 * Exchange a valid browser callback code with Google.
	 *
	 * @param \Google\Client $client The configured Google client.
	 * @param mixed          $code   The callback code.
	 *
	 * @return ?object
	 */
	private static function exchangeWebOauthCode(
		\Google\Client $client,
		mixed $code): ?object
	{
		$authorizedClient = null;
		$isStringCode = is_string($code);

		if ($isStringCode === true && $code !== '')
		{
			$response = $client->fetchAccessTokenWithAuthCode($code);
			$token = OAuthTokens::getValidAccessToken($response);

			if ($token !== null)
			{
				$client->setAccessToken($token);
				$authorizedClient = $client;
			}
		}

		return $authorizedClient;
	}
}
