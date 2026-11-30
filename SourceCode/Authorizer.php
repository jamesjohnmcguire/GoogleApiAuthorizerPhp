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
 * Authorizer class.
 *
 * Contains all the core functionality for authorization.
 */
class Authorizer
{
	/**
	 * @var string Session key for pending web OAuth states.
	 */
	private const WEB_OAUTH_STATE_KEY = 'digitalzenworks.google-api-oauth';

	/**
	 * @var int Maximum pending web sign-ins per browser session.
	 */
	private const MAX_WEB_OAUTH_STATES = 8;

	/**
	 * Name.
	 *
	 * @var string
	 */
	public string $name;

	/**
	 * Scopes.
	 *
	 * @var array
	 */
	public array $scopes;

	/**
	 * Prompt user.
	 *
	 * @var boolean
	 */
	public bool $promptUser = true;

	/**
	 * Show warnings.
	 *
	 * @var boolean
	 */
	public bool $showWarnings = true;

	/**
	 * Constructor.
	 *
	 * Constructor method.
	 *
	 * @param string $name    The name of the project requesting authorization.
	 * @param array  $scopes  The requested scopes of the project.
	 * @param array  $options Additional options.
	 */
	public function __construct(
		?string $name,
		?array $scopes,
		?array $options = null)
	{
		$this->name = $name;
		$this->scopes = $scopes;

		// Process options.
		if ($options !== null)
		{
			$keyExists = array_key_exists('promptUser', $options);
			if ($keyExists === true)
			{
				$this->promptUser = $options['promptUser'];
			}

			$keyExists = array_key_exists('showWarnings', $options);
			if ($keyExists === true)
			{
				$this->showWarnings = $options['showWarnings'];
			}
		}
	}

	/**
	 * Authorize method.
	 *
	 * Main static method for authorization.
	 *
	 * @param Mode   $mode                   The type of authorization to
	 *                                       process.
	 * @param string $credentialsFilePath    The standard project credentials
	 *                                       json file.
	 * @param string $serviceAccountFilePath The service account credentials
	 *                                       json file.
	 * @param string $tokensFilePath         The tokens json file.
	 * @param string $name                   The name of the project requesting
	 *                                       authorization.
	 * @param array  $scopes                 The requested scopes of the
	 *                                       project.
	 * @param string $redirectUrl            The URL which the authorization
	 *                                       will complete to.
	 * @param array  $options                Additional options.
	 *
	 * @return ?object
	 */
	public static function authorize(
		Mode $mode,
		?string $credentialsFilePath,
		?string $serviceAccountFilePath,
		?string $tokensFilePath,
		?string $name,
		?array $scopes,
		?string $redirectUrl = null,
		?array $options = null): ?object
	{
		$client = null;

		$promptUser = true;
		$showWarnings = true;

		// Process options.
		if ($options !== null)
		{
			$keyExists = array_key_exists('promptUser', $options);
			if ($keyExists === true)
			{
				$promptUser = $options['promptUser'];
			}

			$keyExists = array_key_exists('showWarnings', $options);
			if ($keyExists === true)
			{
				$showWarnings = $options['showWarnings'];
			}
		}

		$client = self::authorizeByMode(
			$mode,
			$credentialsFilePath,
			$serviceAccountFilePath,
			$tokensFilePath,
			$name,
			$scopes,
			$redirectUrl,
			$showWarnings);

		// Avoid prompting again after an explicitly selected interactive mode.
		if (($mode !== Mode::OAuth || PHP_SAPI === 'cli') &&
			($mode !== Mode::Request || PHP_SAPI !== 'cli'))
		{
			$client = self::finalFallBack(
				$client,
				$credentialsFilePath,
				$tokensFilePath,
				$name,
				$scopes,
				$redirectUrl,
				$promptUser,
				$showWarnings);
		}

		return $client;
	}

	/**
	 * Authorize by OAuth method.
	 *
	 * Main static method for OAuth authorization.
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
	public static function authorizeOauth(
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
			$credentialsPath = $credentialsFilePath ?? '';
			$isFile = is_file($credentialsPath);
			$isReadable = is_readable($credentialsPath);

			if ($isFile === true && $isReadable === true)
			{
				try
				{
					$client = self::setClient(
						$credentialsPath,
						$name ?? '',
						$scopes ?? [],
						true,
						false);
				}
				catch (\Exception)
				{
					$client = null;
				}
			}

			$client = self::authorizeWebOauth($client, $redirectUrl, $_GET);

			if ($client === null && $showWarnings === true)
			{
				echo 'WARNING: Web OAuth authorization failed' . PHP_EOL;
			}
		}

		return $client;
	}

	/**
	 * Authorize by service account method.
	 *
	 * Main static method for service account authorization.
	 *
	 * @param string  $serviceAccountFilePath The service account credentials
	 *                                        json file.
	 * @param string  $name                   The name of the project requesting
	 *                                        authorization.
	 * @param array   $scopes                 The requested scopes of the
	 *                                        project.
	 * @param boolean $showWarnings           Indicates whether to output
	 *                                        warnings or not.
	 *
	 * @return ?object
	 */
	public static function authorizeServiceAccount(
		?string $serviceAccountFilePath,
		?string $name,
		?array $scopes,
		bool $showWarnings): ?object
	{
		$client = null;
		$credentials = null;
		$useEnvironment = false;

		$isFile = false;

		if ($serviceAccountFilePath !== null)
		{
			$isFile = is_file($serviceAccountFilePath);
		}

		if ($serviceAccountFilePath !== null && $isFile === true)
		{
			$credentials =
				self::readServiceAccountConfig($serviceAccountFilePath);
		}
		else
		{
			$environmentPath = getenv('GOOGLE_APPLICATION_CREDENTIALS');

			if ($environmentPath !== false)
			{
				$useEnvironment = is_file($environmentPath);
			}
		}

		if ($credentials !== null || $useEnvironment === true)
		{
			$client =
				self::setClient(null, $name, $scopes, false, $showWarnings);

			if ($client !== null && $credentials !== null)
			{
				$client->setAuthConfig($credentials);
				$quotaProject = getenv('GOOGLE_CLOUD_QUOTA_PROJECT');

				if ($quotaProject === false || $quotaProject === '')
				{
					$quotaProject = $credentials['quota_project_id'] ?? null;
				}

				$client->setConfig('quota_project', $quotaProject);
			}
			elseif ($client !== null)
			{
				$client->useApplicationDefaultCredentials();
			}
		}

		if ($client === null && $showWarnings === true)
		{
			echo 'WARNING: Service account credentials not set' . PHP_EOL;
		}

		return $client;
	}

	/**
	 * Authorize by tokens method.
	 *
	 * Main static method for tokens authorization.
	 *
	 * @param string  $credentialsFilePath The standard project credentials json
	 *                                     file.
	 * @param string  $tokensFilePath      The tokens json file.
	 * @param string  $name                The name of the project requesting
	 *                                     authorization.
	 * @param array   $scopes              The requested scopes of the project.
	 * @param boolean $showWarnings        Indicates whether to output
	 *                                     warnings or not.
	 *
	 * @return ?object
	 */
	public static function authorizeToken(
		?string $credentialsFilePath,
		?string $tokensFilePath,
		?string $name,
		?array $scopes,
		bool $showWarnings): ?object
	{
		$client = null;
		$tokenPath = $tokensFilePath ?? 'token.json';

		$accessToken = self::authorizeTokenFile($tokenPath, $showWarnings);

		if ($accessToken !== null)
		{
			$client = self::setClient(
				$credentialsFilePath,
				$name,
				$scopes,
				true,
				$showWarnings);

			if ($client !== null)
			{
				$client->setAccessToken($accessToken);
			}
		}

		return $client;
	}

	/**
	 * Prompt for authorization code CLI method.
	 *
	 * Prompts the user the authorization code in the command line interface.
	 *
	 * @param string  $credentialsFilePath The standard project credentials json
	 *                                     file.
	 * @param string  $tokensFilePath      The tokens json file.
	 * @param string  $name                The name of the project requesting
	 *                                     authorization.
	 * @param array   $scopes              The requested scopes of the project.
	 * @param boolean $showWarnings        Indicates whether to output warnings
	 *                                     or not.
	 *
	 * @return ?object
	 */
	public static function requestAuthorization(
		?string $credentialsFilePath,
		?string $tokensFilePath,
		?string $name,
		?array $scopes,
		bool $showWarnings): ?object
	{
		if (PHP_SAPI !== 'cli')
		{
			if ($showWarnings === true)
			{
				echo 'WARNING: Requesting user authorization only works at ' .
					'the command line' . PHP_EOL;
			}

			return null;
		}

		$warning = 'WARNING: Desktop OAuth did not return a token';

		try
		{
			$credentials = self::readCliCredentials($credentialsFilePath);
			$client = self::setClient(
				$credentials,
				$name ?? '',
				$scopes ?? [],
				true,
				$showWarnings);

			if ($client === null)
			{
				return null;
			}

			if (isset($credentials['installed']) === false)
			{
				return self::authorizeCliOauth(
					$client,
					$tokensFilePath,
					$showWarnings,
					STDIN);
			}

			$tokens = DesktopOAuth::requestTokens($client);
			$hasValidToken = self::isValidAccessToken($tokens);

			if ($hasValidToken === true)
			{
				return self::setAccessToken(
					$client,
					$tokens,
					$tokensFilePath,
					$showWarnings);
			}
		}
		catch (\Exception)
		{
			$warning = 'WARNING: CLI OAuth authorization failed';
		}

		if ($showWarnings === true)
		{
			echo $warning . PHP_EOL;
		}

		return null;
	}

	/**
	 * Authorize method.
	 *
	 * Main static method for authorization.
	 *
	 * @param Mode   $mode                   The type of authorization to
	 *                                       process.
	 * @param string $credentialsFilePath    The standard project credentials
	 *                                       json file.
	 * @param string $serviceAccountFilePath The service account credentials
	 *                                       json file.
	 * @param string $tokensFilePath         The tokens json file.
	 * @param string $redirectUrl            The URL which the authorization
	 *                                       will complete to.
	 *
	 * @return ?object
	 */
	public function apiAuthorize(
		Mode $mode,
		?string $credentialsFilePath,
		?string $serviceAccountFilePath,
		?string $tokensFilePath,
		?string $redirectUrl = null): ?object
	{
		$options =
		[
			'promptUser'   => $this->promptUser,
			'showWarnings' => $this->showWarnings
		];

		$client = self::authorize(
			$mode,
			$credentialsFilePath,
			$serviceAccountFilePath,
			$tokensFilePath,
			$this->name,
			$this->scopes,
			$redirectUrl,
			$options);

		return $client;
	}

	/**
	 * Authorize by OAuth method.
	 *
	 * Main static method for OAuth authorization.
	 *
	 * @param string $credentialsFilePath The standard project credentials json
	 *                                    file.
	 * @param string $redirectUrl         The URL which the authorization will
	 *                                    complete to.
	 *
	 * @return ?object
	 */
	public function apiAuthorizeOauth(
		?string $credentialsFilePath,
		?string $redirectUrl): ?object
	{
		$client = self::authorizeOauth(
			$credentialsFilePath,
			$this->name,
			$this->scopes,
			$redirectUrl,
			$this->showWarnings);

		return $client;
	}

	/**
	 * Authorize by service account method.
	 *
	 * Main static method for service account authorization.
	 *
	 * @param string $serviceAccountFilePath The service account credentials
	 *                                       json file.
	 *
	 * @return ?object
	 */
	public function apiAuthorizeServiceAccount(
		?string $serviceAccountFilePath): ?object
	{
		$client = self::authorizeServiceAccount(
			$serviceAccountFilePath,
			$this->name,
			$this->scopes,
			$this->showWarnings);

		return $client;
	}

	/**
	 * Authorize by tokens method.
	 *
	 * Main static method for tokens authorization.
	 *
	 * @param string $credentialsFilePath The standard project credentials json
	 *                                    file.
	 * @param string $tokensFilePath      The tokens json file.
	 *
	 * @return ?object
	 */
	public function apiAuthorizeToken(
		?string $credentialsFilePath,
		?string $tokensFilePath): ?object
	{
		$client = self::authorizeToken(
			$credentialsFilePath,
			$tokensFilePath,
			$this->name,
			$this->scopes,
			$this->showWarnings);

		return $client;
	}

	/**
	 * Prompt for authorization code CLI method.
	 *
	 * Prompts the user the authorization code in the command line interface.
	 *
	 * @param string $credentialsFilePath The standard project credentials json
	 *                                    file.
	 * @param string $tokensFilePath      The tokens json file.
	 *
	 * @return ?object
	 */
	public function requestApiAuthorization(
		?string $credentialsFilePath,
		?string $tokensFilePath): ?object
	{
		$client = self::requestAuthorization(
			$credentialsFilePath,
			$tokensFilePath,
			$this->name,
			$this->scopes,
			$this->showWarnings);

		return $client;
	}

	/**
	 * Authorize by mode method.
	 *
	 * Main sub method for authorization.
	 *
	 * @param Mode    $mode                   The file to process.
	 * @param string  $credentialsFilePath    The standard project credentials
	 *                                        json file.
	 * @param string  $serviceAccountFilePath The service account credentials
	 *                                        file.
	 * @param string  $tokensFilePath         The tokens json file.
	 * @param string  $name                   The name of the project requesting
	 *                                        authorization.
	 * @param array   $scopes                 The requested scopes of the
	 *                                        project.
	 * @param string  $redirectUrl            The URL which the authorization
	 *                                        will complete to.
	 * @param boolean $showWarnings           Indicates whether to output
	 *                                        warnings or not.
	 *
	 * @return ?object
	 */
	private static function authorizeByMode(
		Mode $mode,
		?string $credentialsFilePath,
		?string $serviceAccountFilePath,
		?string $tokensFilePath,
		?string $name,
		?array $scopes,
		?string $redirectUrl,
		bool $showWarnings): ?object
	{
		$client = null;

		switch ($mode)
		{
			case Mode::Discover:
				$client = self::authorizeToken(
					$credentialsFilePath,
					$tokensFilePath,
					$name,
					$scopes,
					$showWarnings);
				
				if ($client === null)
				{
					$client = self::authorizeServiceAccount(
						$serviceAccountFilePath,
						$name,
						$scopes,
						$showWarnings);

					// Http fall back, redirect user for confirmation.
					if ($client === null && PHP_SAPI !== 'cli')
					{
						$client = self::requestAuthorization(
							$credentialsFilePath,
							$tokensFilePath,
							$name,
							$scopes,
							$showWarnings);
					}
					// Else use final fall back.
				}
				break;
			case Mode::OAuth:
				$client = self::authorizeOauth(
					$credentialsFilePath,
					$name,
					$scopes,
					$redirectUrl,
					$showWarnings);
				break;
			case Mode::Request:
				$client = self::requestAuthorization(
					$credentialsFilePath,
					$tokensFilePath,
					$name,
					$scopes,
					$showWarnings);
				break;
			case Mode::ServiceAccount:
				$client = self::authorizeServiceAccount(
					$serviceAccountFilePath,
					$name,
					$scopes,
					$showWarnings);
				break;
			case Mode::Token:
				$client = self::authorizeToken(
					$credentialsFilePath,
					$tokensFilePath,
					$name,
					$scopes,
					$showWarnings);
				break;
			default:
				// Use final fall back.
				break;
		}

		return $client;
	}

	/**
	 * Read credentials for a client configured with a service-account file.
	 *
	 * @param string $path The path to the service-account JSON file.
	 *
	 * @return ?array
	 */
	private static function readServiceAccountConfig(string $path): ?array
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
				$config = $credentials + ['client_id' => ''];
			}
		}

		return $config;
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
	private static function authorizeWebOauth(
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

					if ($hasCode === true || $hasError === true || $hasState === true)
					{
						$authorizedClient =
							self::handleWebOauthCallback($client, $validUrl, $query);
					}
					else
					{
						$authorizedClient = self::redirectWebOauth($client, $validUrl);
					}
				}
				catch (\Exception)
				{
					$authorizedClient = null;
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
			$state = self::prepareWebOauthState($callbackUrl, null);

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
			$state = self::prepareWebOauthState($callbackUrl, $receivedState);
			$hasError = array_key_exists('error', $query);

			if ($state !== null && $hasError === false)
			{
				$code = $query['code'] ?? null;
				$authorizedClient = self::exchangeWebOauthCode($client, $code);
			}
		}

		return $authorizedClient;
	}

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
	private static function prepareWebOauthState(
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

			if ($sessionStatus === PHP_SESSION_ACTIVE || $startedSession === true)
			{
				try
				{
					if ($receivedState === null)
					{
						$state = self::issueWebOauthState($callbackUrl);
					}
					else
					{
						$state = self::consumeWebOauthState($callbackUrl, $receivedState);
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

		$_SESSION[self::WEB_OAUTH_STATE_KEY] =
			array_slice($pendingStates, -self::MAX_WEB_OAUTH_STATES, null, true);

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
			$token = $client->fetchAccessTokenWithAuthCode($code);
			$isValidToken = self::isValidAccessToken($token);

			if ($isValidToken === true)
			{
				$client->setAccessToken($token);
				$authorizedClient = $client;
			}
		}

		return $authorizedClient;
	}

	/**
	 * Load the OAuth tokens from the selected file.
	 *
	 * @param string  $tokensFilePath The tokens json file.
	 * @param boolean $showWarnings   Indicates whether to output warnings.
	 *
	 * @return ?array
	 */
	private static function authorizeTokenFile(
		string $tokensFilePath,
		bool $showWarnings): ?array
	{
		$accessToken = null;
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

		$isValidToken = self::isValidAccessToken($tokenData);

		if ($isValidToken === true)
		{
			$accessToken = $tokenData;
		}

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
	 * Check whether the response contains a usable access token.
	 *
	 * @param mixed $tokenData The decoded token response.
	 *
	 * @return boolean
	 */
	private static function isValidAccessToken(mixed $tokenData): bool
	{
		$isValid = false;
		$isArray = is_array($tokenData);

		if ($isArray === true)
		{
			$tokenValue = $tokenData['access_token'] ?? null;
			$isStringToken = is_string($tokenValue);
			$hasError = array_key_exists('error', $tokenData);

			if ($isStringToken === true && $tokenValue !== '' && $hasError === false)
			{
				$isValid = true;
			}
		}

		return $isValid;
	}

	/**
	 * Final fall back authorization method.
	 *
	 * Last change method for authorization, usually requiring user interaction.
	 *
	 * @param object  $client              The client object.
	 * @param string  $credentialsFilePath The standard project credentials json
	 *                                     file.
	 * @param string  $tokensFilePath      The tokens json file.
	 * @param string  $name                The name of the project requesting
	 *                                     authorization.
	 * @param array   $scopes              The requested scopes of the project.
	 * @param string  $redirectUrl         The URL which the authorization will
	 *                                     complete to.
	 * @param boolean $promptUser          Indicates whether to prompt the user
	 *                                     to continue.
	 * @param boolean $showWarnings        Indicates whether to output warnings.
	 *
	 * @return ?object
	 */
	private static function finalFallBack(
		?object $client,
		?string $credentialsFilePath,
		?string $tokensFilePath,
		?string $name,
		?array $scopes,
		?string $redirectUrl,
		bool $promptUser,
		bool $showWarnings)
	{
		if ($client === null && $promptUser === true)
		{
			if (PHP_SAPI === 'cli')
			{
				$client = self::requestAuthorization(
					$credentialsFilePath,
					$tokensFilePath,
					$name,
					$scopes,
					$showWarnings);
			}
			else
			{
				$client = self::authorizeOauth(
					$credentialsFilePath,
					$name,
					$scopes,
					$redirectUrl,
					$showWarnings);
			}
		}

		return $client;
	}

	/**
	 * Is valid json method.
	 *
	 * Checks if the given string is in valid json format.
	 *
	 * @param string $json The string to check.
	 *
	 * @return boolean
	 */
	private static function isValidJson(?string $json): bool
	{
		$isValidJson = false;

		json_decode($json);
		$check = json_last_error();

		if ($check === JSON_ERROR_NONE)
		{
			$isValidJson = true;
		}

		return $isValidJson;
	}

	/**
	 * Read the same credentials used for both flow selection and setup.
	 *
	 * @param string|null $filePath The OAuth credentials file.
	 *
	 * @return ?array
	 *
	 * @throws \RuntimeException         If the file could not be read.
	 * @throws \UnexpectedValueException If the JSON is not a configuration.
	 */
	private static function readCliCredentials(?string $filePath): ?array
	{
		if ($filePath === null || is_file($filePath) === false)
		{
			return null;
		}

		// The caller reports file read errors through showWarnings.
		// phpcs:ignore Generic.PHP.NoSilencedErrors
		$json = @file_get_contents($filePath);
		if ($json === false)
		{
			throw new \RuntimeException('Could not read OAuth credentials');
		}

		$credentials = json_decode($json, true);
		if (is_array($credentials) === false || $credentials === [])
		{
			throw new \UnexpectedValueException('Invalid OAuth credentials');
		}

		return $credentials;
	}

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
	private static function authorizeCliOauth(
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
				$authorizationCode =
					self::promptForAuthorizationCodeCli($authorizationUrl, $input);

				if ($authorizationCode !== null)
				{
					$accessToken =
						$client->fetchAccessTokenWithAuthCode($authorizationCode);
					$hasValidToken = self::isValidAccessToken($accessToken);

					if ($hasValidToken === true)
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
				$authorizedClient = null;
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
	 * Set access token method.
	 *
	 * Sets the access token in the client and stores the tokens in a file.
	 *
	 * @param object  $client         The client object.
	 * @param array   $tokens         The token response from Google.
	 * @param string  $tokensFilePath The tokens json file.
	 * @param boolean $showWarnings   Indicates whether to output warnings or
	 *                                not.
	 *
	 * @return ?object
	 */
	private static function setAccessToken(
		?object $client,
		?array $tokens,
		?string $tokensFilePath,
		bool $showWarnings): ?object
	{
		$updatedClient = null;
		$isArray = false;

		if ($client !== null && $tokens !== null)
		{
			$isArray = is_array($tokens);
			$errorExists = array_key_exists('error', $tokens);

			if ($isArray === true && $errorExists === false)
			{
				$client->setAccessToken($tokens);
				$updatedClient = $client;

				$isEmpty = empty($tokensFilePath);

				if ($isEmpty === false)
				{
					$saved = self::saveTokenFile($tokensFilePath, $tokens);

					if ($saved === false && $showWarnings === true)
					{
						echo 'WARNING: Could not save token file - ' .
							$tokensFilePath . PHP_EOL;
					}
				}
			}
		}

		if ($updatedClient === null && $showWarnings === true)
		{
			if ($tokens === null)
			{
				echo 'Tokens is null' . PHP_EOL;
			}
			elseif ($isArray === false)
			{
				echo 'Tokens is not an array' . PHP_EOL;
			}
			elseif ($errorExists === true)
			{
				echo 'Error key exists in tokens' . PHP_EOL;
			}
			else
			{
				echo 'Problem with tokens object' . PHP_EOL;
			}
		}

		return $updatedClient;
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
	private static function saveTokenFile(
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

	/**
	 * Set client method.
	 *
	 * Creates a new client object and sets default properties.
	 *
	 * @param string|array|null $credentials         The credentials file or config.
	 * @param string            $name                The application name.
	 * @param array             $scopes              The scopes to request.
	 * @param boolean           $credentialsRequired Whether credentials are required.
	 * @param boolean           $showWarnings        Whether to report failures.
	 *
	 * @return ?\Google\Client
	 */
	private static function setClient(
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
		elseif ($credentialsRequired === true && $showWarnings === true)
		{
			echo 'credentials not found' . PHP_EOL;
		}

		return $client;
	}
}
