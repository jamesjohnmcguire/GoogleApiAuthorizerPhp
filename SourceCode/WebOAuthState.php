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
 * Internal helper for tracking pending browser OAuth requests.
 */
final class WebOAuthState
{
	/**
	 * @var string Session key for pending web OAuth states.
	 */
	private const WEB_OAUTH_STATE_KEY = 'digitalzenworks.google-api-oauth';

	/**
	 * @var int Maximum pending web sign-ins per browser session.
	 */
	private const MAX_WEB_OAUTH_STATES = 8;

	// Session failures use the existing web OAuth warning.
	// phpcs:disable Generic.PHP.NoSilencedErrors
	/**
	 * Issue or consume state using the caller's session or a short-lived lock.
	 *
	 * @param string $callbackUrl   The callback URL.
	 * @param string $receivedState The state returned by Google, if present.
	 *
	 * @return ?string
	 */
	public static function prepare(
		string $callbackUrl,
		?string $receivedState): ?string
	{
		$state = null;
		$hasSessionSupport = function_exists('session_status');

		if ($hasSessionSupport === true)
		{
			$sessionStatus = session_status();
			$startedSession = false;
			$headersSent = headers_sent();

			if ($sessionStatus === PHP_SESSION_NONE && $headersSent === false)
			{
				$startedSession = @session_start(
					['use_only_cookies' => true, 'use_strict_mode' => true]);
			}

			if ($sessionStatus === PHP_SESSION_ACTIVE ||
				$startedSession === true)
			{
				try
				{
					if ($receivedState === null)
					{
						$state = self::issueWebOauthState($callbackUrl);
					}
					else
					{
						$state = self::consumeWebOauthState(
							$callbackUrl,
							$receivedState);
					}
				}
				finally
				{
					if ($startedSession === true)
					{
						$saved = @session_write_close();

						if ($saved === false)
						{
							$state = null;
						}
					}
				}
			}
		}

		return $state;
	}

	// phpcs:enable Generic.PHP.NoSilencedErrors

	/**
	 * Register a separate state for each pending browser sign-in.
	 *
	 * @param string $callbackUrl The callback URL.
	 *
	 * @return string
	 */
	private static function issueWebOauthState(string $callbackUrl): string
	{
		$randomBytes = random_bytes(32);
		$state = bin2hex($randomBytes);
		$pendingStates = self::getPendingWebOauthStates();
		$pendingStates[$state] = $callbackUrl;
		$offset = -self::MAX_WEB_OAUTH_STATES;

		$_SESSION[self::WEB_OAUTH_STATE_KEY] = array_slice(
			$pendingStates,
			$offset,
			null,
			true);

		return $state;
	}

	/**
	 * Remove the matching state before exchanging a callback code.
	 *
	 * @param string $callbackUrl   The callback URL.
	 * @param string $receivedState The state returned by Google.
	 *
	 * @return ?string
	 */
	private static function consumeWebOauthState(
		string $callbackUrl,
		string $receivedState): ?string
	{
		$matchedState = null;
		$pendingStates = self::getPendingWebOauthStates();

		foreach ($pendingStates as $state => $savedCallbackUrl)
		{
			$isStringState = is_string($state);

			if ($isStringState === true && $callbackUrl === $savedCallbackUrl)
			{
				$matches = hash_equals($state, $receivedState);

				if ($matches === true)
				{
					unset($pendingStates[$state]);
					$_SESSION[self::WEB_OAUTH_STATE_KEY] = $pendingStates;
					$matchedState = $state;

					break;
				}
			}
		}

		return $matchedState;
	}

	/**
	 * Get the pending authorization requests for the active session.
	 *
	 * @return array
	 */
	private static function getPendingWebOauthStates(): array
	{
		$pendingStates = $_SESSION[self::WEB_OAUTH_STATE_KEY] ?? [];
		$isArray = is_array($pendingStates);

		if ($isArray === false)
		{
			$pendingStates = [];
		}

		return $pendingStates;
	}
}
