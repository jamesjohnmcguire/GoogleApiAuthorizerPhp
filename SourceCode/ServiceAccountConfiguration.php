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
 * Internal configuration helper for service-account clients.
 */
final class ServiceAccountConfiguration
{
	/**
	 * Check whether the environment points to an existing credentials file.
	 *
	 * @return boolean
	 */
	public static function hasEnvironmentCredentialsFile(): bool
	{
		$hasFile = false;
		$environmentPath = getenv('GOOGLE_APPLICATION_CREDENTIALS');

		if ($environmentPath !== false)
		{
			$hasFile = is_file($environmentPath);
		}

		return $hasFile;
	}

	/**
	 * Read credentials for a client configured with a service-account file.
	 *
	 * @param string $path The path to the service-account JSON file.
	 *
	 * @return ?array
	 */
	public static function readCredentialsFile(string $path): ?array
	{
		$config = null;
		$credentials = null;
		$isReadable = is_readable($path);

		if ($isReadable === true)
		{
			$json = file_get_contents($path);

			if ($json !== false)
			{
				$credentials = json_decode($json, true);
			}
		}

		// Only pass decoded credentials with a service-account identity & key.
		$isArray = is_array($credentials);

		if ($isArray === true)
		{
			$email = $credentials['client_email'] ?? null;
			$key = $credentials['private_key'] ?? null;
			$credentialsType = null;
			$hasCredentialsType = array_key_exists('type', $credentials);

			if ($hasCredentialsType === true)
			{
				$credentialsType = $credentials['type'];
			}

			$isStringEmail = is_string($email);
			$isStringKey = is_string($key);

			if ($credentialsType === 'service_account' &&
				$isStringEmail === true &&
				$email !== '' &&
				$isStringKey === true &&
				$key !== '')
			{
				// Google's setAuthConfig() reads client_id even if omitted.
				$config = $credentials + ['client_id' => ''];
			}
		}

		return $config;
	}

	/**
	 * Resolve the quota project for an explicit service-account file.
	 *
	 * The environment override takes precedence over the JSON value.
	 *
	 * @param array $credentials The service-account credentials.
	 *
	 * @return mixed
	 */
	public static function resolveQuotaProject(array $credentials): mixed
	{
		$quotaProject = getenv('GOOGLE_CLOUD_QUOTA_PROJECT');

		if ($quotaProject === false || $quotaProject === '')
		{
			$quotaProject = $credentials['quota_project_id'] ?? null;
		}

		return $quotaProject;
	}
}
