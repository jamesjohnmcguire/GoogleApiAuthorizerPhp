# Release Notes

## 2.0.0

### Upgrading from 1.2.4

The existing `Authorizer` methods and `Mode` values still apply. In your
application, update the Composer requirement to opt into 2.x.

```sh
composer require digitalzenworks/google-api-authorization:^2.0
```

- **Token files.** Pass a readable file with a valid access token or pass
  `null` to use the default `token.json`. A missing or invalid explicit token
  file fails that authorization attempt.
- **Web OAuth.** Start authorization before sending output. Keep the same PHP
  session through the callback, which must carry the one-time `state` issued
  when the library starts consent.
- **Desktop OAuth.** With Google Desktop app credentials, open the printed URL
  in a browser on the same machine. The library receives the code through a
  temporary loopback callback and exchanges it using PKCE. Custom callbacks
  still accept manual code entry.
- **Service accounts.** An explicit service-account file configures its own
  client. Set `GOOGLE_APPLICATION_CREDENTIALS` directly if other code needs it.
  When the explicit path is omitted or missing, the library can use the
  environment variable. An existing malformed file fails authorization.

### Authorization fixes

- Load existing token files without rewriting them. Replace the destination
  only after a complete write when saving new tokens.
- Handle missing OAuth credentials, declined consent, and failed token
  exchanges. CLI authorization also handles blank input and end of input,
  rejects retired out-of-band redirects, and avoids duplicate prompts.
- Honor `showWarnings` during automatic OAuth fallback.

### Installation and development

- Composer enforces the documented PHP 8.1.1 runtime minimum.
- Refresh the Google API PHP Client dependencies and correct the Composer
  installation command and examples.
- Update the PHPUnit suite and add Bash scripts, PHPStan level 5, and PHPMD.
