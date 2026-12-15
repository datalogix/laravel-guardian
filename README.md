# Laravel Guardian

[![ci](https://img.shields.io/github/actions/workflow/status/datalogix/laravel-guardian/datalogix.yml?branch=main&label=ci)](https://github.com/datalogix/laravel-guardian/actions/workflows/datalogix.yml)
[![codecov](https://codecov.io/gh/datalogix/laravel-guardian/branch/main/graph/badge.svg)](https://codecov.io/gh/datalogix/laravel-guardian)
[![License](https://poser.pugx.org/datalogix/laravel-guardian/license)](https://packagist.org/packages/datalogix/laravel-guardian)

Authentication for Laravel: login, registration, password reset, and e-mail verification, with a Livewire or an Inertia front-end, and [plugins](docs/plugins.md) for the rest.

```bash
composer require datalogix/laravel-guardian
```

Installation and guides: **[docs](docs/README.md)**

## Plugins

Each is a package of its own, [added to the fortresses](docs/plugins.md) that use it:

| Logging in                                                                                                                |                                                                                   |
| ------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------- |
| [`laravel-guardian-email-login`](https://github.com/datalogix/laravel-guardian-email-login/blob/main/docs/email-login.md) | Log in with a link or a code sent by e-mail                                       |
| [`laravel-guardian-oauth`](https://github.com/datalogix/laravel-guardian-oauth/blob/main/docs/oauth.md)                   | Log in and register with Google, GitHub and other Socialite providers             |
| [`laravel-guardian-passkeys`](https://github.com/datalogix/laravel-guardian-passkeys/blob/main/docs/passkeys.md)          | Log in with the fingerprint, the face or the PIN of the device, or a security key |
| [`laravel-guardian-two-factor`](https://github.com/datalogix/laravel-guardian-two-factor/blob/main/docs/two-factor.md)    | Authenticator app, e-mail or SMS codes, recovery codes, trusted devices           |
| [`laravel-guardian-invitations`](https://github.com/datalogix/laravel-guardian-invitations/blob/main/docs/invitations.md) | Accounts made by the application, whose users choose the password                 |
| [`laravel-guardian-br`](https://github.com/datalogix/laravel-guardian-br/blob/main/docs/br.md)                            | Log in with a CPF or a CNPJ, and their validation rules                           |

| Account                                                                                                       |                                                                       |
| ------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------- |
| [`laravel-guardian-account`](https://github.com/datalogix/laravel-guardian-account/blob/main/docs/account.md) | Profile, password update and e-mail change pages                      |
| [`laravel-guardian-privacy`](https://github.com/datalogix/laravel-guardian-privacy/blob/main/docs/privacy.md) | Data export, account deletion, inactive accounts and terms acceptance |

| Security                                                                                                                              |                                                                      |
| ------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| [`laravel-guardian-password-policy`](https://github.com/datalogix/laravel-guardian-password-policy/blob/main/docs/password-policy.md) | Forced password changes, expiry, history and breached passwords      |
| [`laravel-guardian-sessions`](https://github.com/datalogix/laravel-guardian-sessions/blob/main/docs/sessions.md)                      | Where users are logged in, and logging the other sessions out        |
| [`laravel-guardian-devices`](https://github.com/datalogix/laravel-guardian-devices/blob/main/docs/devices.md)                         | The browsers each user logged in from, and the logins from a new one |
| [`laravel-guardian-activity`](https://github.com/datalogix/laravel-guardian-activity/blob/main/docs/activity.md)                      | What happens to each account, kept and listed to its user            |
| [`laravel-guardian-notifications`](https://github.com/datalogix/laravel-guardian-notifications/blob/main/docs/notifications.md)       | The security events, sent to the user                                |

## License

MIT — see [LICENSE](LICENSE).
