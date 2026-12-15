# Documentation

## Getting started

- [Introduction](introduction.md): what Guardian does
- [Installation](installation.md): requirements, front-ends and the quick start

## Usage

- [Fortresses](fortresses.md): presets, guards, routes, front-ends, configuration and production
- [Logging in](login.md): failed attempts, registration and e-mail verification
- [Passwords](passwords.md): reset and confirmation
- [Logged-in users](users.md): pages, sessions, account events and deleted users

## Plugins

- [Using plugins](plugins.md): adding one to a fortress, and the plugins of Guardian
- [Account pages](plugins/account.md): profile, password update and e-mail change
- [Account activity](plugins/activity.md): what happens to each account, kept and listed to its user
- [Brazilian identifiers](plugins/br.md): logging in with a CPF or a CNPJ
- [Known devices](plugins/devices.md): the browsers each user logged in from
- [E-mail login](plugins/email-login.md): a link or a code instead of the password
- [Invitations](plugins/invitations.md): accounts made by the application
- [Notifications](plugins/notifications.md): the security events, sent to the user
- [Social login](plugins/oauth.md): logging in with a Laravel Socialite provider
- [Passkeys](plugins/passkeys.md): logging in with the fingerprint, the face or the PIN of the device
- [Password policy](plugins/password-policy.md): forced changes, history and breached passwords
- [Privacy](plugins/privacy.md): data export, account deletion, inactive accounts and terms
- [Active sessions](plugins/sessions.md): where users are logged in, and logging the others out
- [Two-factor authentication](plugins/two-factor.md): authenticator apps, codes, recovery codes and trusted devices

## Writing plugins

- [Writing a plugin](writing-plugins.md): the plugin class, its conventions and everything it can add
- [Pages of a plugin](plugin-pages.md): the feature, the Livewire component and the Inertia controller of a page
- [Testing a plugin](plugin-testing.md): the test case and its helpers
