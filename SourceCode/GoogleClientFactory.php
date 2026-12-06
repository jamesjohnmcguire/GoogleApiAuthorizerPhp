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
 * Internal helper for creating configured Google clients.
 */
final class GoogleClientFactory
{
	/**
	 * Create a Google client with the library defaults.
	 *
	 * @param string|array|null $credentials         The credentials file or config.
	 * @param string            $name                The application name.
	 * @param array             $scopes              The scopes to request.
	 * @param boolean           $credentialsRequired Whether credentials are required.
	 * @param boolean           $showWarnings        Whether to report failures.
	 *
	 * @return ?\Google\Client
	 */
	public static function create(
		string|array|null $credentials,
		string $name,
		array $scopes,
		bool $credentialsRequired,
		bool $showWarnings): ?\Google\Client
	{
		$client = null;
		$exists = is_array($credentials);

		if (is_string($credentials) === true)
		{
			$exists = file_exists($credentials);
		}

		if ($credentialsRequired === false || $exists === true)
		{
			$client = new \Google_Client();

			$client->setAccessType('offline');
			$client->setApplicationName($name);
			$client->setPrompt('select_account consent');
			$client->setScopes($scopes);
	
			if ($exists === true)
			{
				$client->setAuthConfig($credentials);
			}
		}
		elseif ($showWarnings === true)
		{
			echo 'credentials not found' . PHP_EOL;
		}

		return $client;
	}
}
