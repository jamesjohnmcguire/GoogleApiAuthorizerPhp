# GoogleApiAuthorization
A library for making authorization for Google API services easy.

## Getting Started

### Requirements/dependencies

* [PHP 8.1.1 or later](https://www.php.net/) for applications using the library.

## Installation
From your application directory, install the [Packagist package](https://packagist.org/packages/digitalzenworks/google-api-authorization).

```sh
composer require digitalzenworks/google-api-authorization
```

For a contributor checkout, clone the [GitHub repository](https://github.com/jamesjohnmcguire/GoogleApiAuthorizerPhp) and follow [Repository Guidelines](AGENTS.md) to install and run the development tools.


## Usage

Call `Authorizer::authorize()` with a specific mode or use `Mode::Discover` to try the available credentials. This example loads OAuth credentials and an existing token from the application directory. It disables interactive fallback.

```php
use DigitalZenWorks\GoogleApiAuthorization\Authorizer;
use DigitalZenWorks\GoogleApiAuthorization\Mode;

require_once __DIR__ . '/vendor/autoload.php';

$credentialsFilePath = __DIR__ . '/credentials.json';
$serviceAccountFilePath = null;
$tokensFilePath = __DIR__ . '/tokens.json';

$client = Authorizer::authorize(
	Mode::Discover,
	$credentialsFilePath,
	$serviceAccountFilePath,
	$tokensFilePath,
	'Google Drive API File Uploader',
	['https://www.googleapis.com/auth/drive'],
	null,
	['promptUser' => false, 'showWarnings' => false]);

if ($client === null)
{
	echo 'Authorization failed.' . PHP_EOL;
}
else
{
	echo 'The Google API client is ready.' . PHP_EOL;
}
```

The main method parameters are:

| Type:    | Parameter:                                        |
| -------- | ------------------------------------------------- |
| Mode     | The Mode to use.                                  |
| ?string  | The standard project credentials json file.       |
| ?string  | The service account credentials json file.        |
| ?string  | The tokens json file.                             |
| ?string  | The name of the project requesting authorization. |
| ?array   | The requested scopes of the project.              |
| ?string  | The URL which the authorization will complete to. |
| ?array   | Additional options.                               |

The different modes are:

| Mode:           |                                                            |
| --------------- | ---------------------------------------------------------- |
| Discover        | Try several different types of authorization until success |
| OAuth           | Prompt the user for OAuth approval (HTTP)                  |
| Request         | Prompt the user for custom approval (CLI)                  |
| ServiceAccount  | Use service account credentials                             |
| Token           | Use existing OAuth tokens                                  |

The different options are:

| Option:       |                                                  | default |
| ------------- | ------------------------------------------------ | ------- |
| promptUser    | If needed, prompt the user for additional action | true    |
| showWarnings  | Output warnings, if present                      | true    |


### CLI consent with Google Desktop credentials

Create an OAuth client of type **Desktop app** and pass its downloaded JSON
file to `Authorizer::authorize()` with `Mode::Request`. Open the printed
consent URL in a browser on the same machine. The CLI waits up to two minutes
for the browser to return to a temporary loopback address and then exchanges the
code using PKCE. Supply a token file path to save the result for later use with
`Mode::Token`.

OAuth configurations with a custom callback still accept a manually supplied
code in the CLI. Google Desktop credentials use the browser callback directly.

### Google consent warnings

Google displays browser consent using the OAuth client and scopes supplied by
your application. Review the audience and requested scopes in that client's
Google Cloud project. [Google OAuth audience settings](https://support.google.com/cloud/answer/15549945?hl=en)

- For an **External** project in **Testing**, add each account you use under
  **Test users**. Google can show a warning during consent. Drive test grants,
  including their refresh tokens, expire after seven days.
- For single-account testing, a **Personal-mode** project is optional. Only the
  Google account that created it can authorize. Google skips the unverified-app
  warning and the seven-day Testing expiry, and still asks for consent.
  [Personal-mode setup](https://console.cloud.google.com/auth/overview/personal)
- For an **External** production app, use **Verification Center** if Google
  requires approval for the sensitive or restricted scopes the app requests.
  [Google OAuth verification](https://support.google.com/cloud/answer/13463073)

## Additional Examples
You can call the authorization modes directly, such as:
```php
		$client = Authorizer::authorizeServiceAccount(
			$serviceAccountFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			false);

		$client = Authorizer::authorizeToken(
			$credentialsFilePath,
			$tokensFilePath,
			'Google Drive API File Uploader',
			['https://www.googleapis.com/auth/drive'],
			false);
```
You can also create an `Authorizer` instance and reuse it.
```php
		$authorizer = new Authorizer('Google Drive API File Uploader',
		['https://www.googleapis.com/auth/drive'],
		['promptUser' => false, 'showWarnings' => false]);

		$client = $authorizer->apiAuthorize(
			Mode::Discover,
			$credentialsFilePath,
			$serviceAccountFilePath,
			$tokensFilePath,
			'http://localhost:8000/test.php');
```

See [the tests](tests/UnitTests.php) for more examples.

## Additional Notes

Web OAuth uses PHP sessions. Start authorization before sending output and use the same browser session for the callback.

When the explicit service account file is omitted or missing, the library can use the file specified by `GOOGLE_APPLICATION_CREDENTIALS`. An existing malformed file fails authorization.

## Contributing

If you have a suggestion that would make this better, please fork the repo and create a pull request. You can also simply open an issue with the tag "enhancement".

### Process:

1. Fork the Project
2. Create your Feature Branch (`git checkout -b feature/AmazingFeature`)
3. Commit your Changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the Branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

### Tests

Run the offline suite with `.\DevelopmentTools\unittests.cmd`. To run the live Google Drive suite, set `GOOGLEAPIAUTHORIZER_TEST_DIRECTORY` to a directory containing `credentials.json`, `ServiceAccount.json`, and `tokens.json` for a test account, then run `.\DevelopmentTools\unittests.cmd --testsuite integration`. The suite requests the narrower `drive.file` scope for its Drive authentication check and uses a temporary copy of the token file.

### Coding style
Please match the current coding style.  Most notably:  
1. One operation per line
2. Use complete English words in variable and method names
3. Attempt to declare variable and method names in a self-documenting manner


## License

Distributed under the MIT License. See `LICENSE` for more information.

## Contact

James John McGuire - [@jamesmc](https://twitter.com/jamesmc) - jamesjohnmcguire@gmail.com

[GitHub repository](https://github.com/jamesjohnmcguire/GoogleApiAuthorizerPhp)
