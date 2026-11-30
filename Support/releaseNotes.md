# Release Notes

## Unreleased

- Updated the Google API PHP Client and its dependencies.
- Bind explicit service-account credentials to each client and reject malformed files.
- Use `token.json` only when no token path is supplied.
- Load existing token files without rewriting them.
- Preserve existing token files when saving new tokens fails.
- Handle web OAuth configuration, consent, and token exchange failures cleanly.
- Validate and consume one-time web OAuth state before exchanging a code.
- Use a loopback callback with PKCE for Google Desktop CLI consent.
- Reject retired CLI OAuth redirects and handle cancelled consent and failed token exchanges.
- Honor the showWarnings option during automatic OAuth fallback.
