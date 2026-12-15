# Plugins

What only some applications need comes in packages of its own, added to the fortresses that use it.

## Using a plugin

Install it with Composer, then add it to a fortress. Its options are the named arguments of `make()`:

```php
use Acme\Plans\PlansPlugin;

Fortress::make()->product()->default()->plugin(PlansPlugin::make(trial: true));
```

`plugins([...])` adds several. The presets of Guardian add none, and `php artisan about` lists those of each fortress. Run `php artisan migrate` after adding one: each option that needs a table or a column loads its own migration.

- Make an instance per fortress: the same one in two throws a `PluginConfigurationException`.
- `PlansPlugin::get()` is the plugin of the current fortress, or of the default one outside its routes.
- `PlansPlugin::for($fortress)` is that of a given fortress. Both throw when it has none.
- `PlansPlugin::enabledFor($fortress)` tells whether the fortress has the plugin and it is on.
- `PlansPlugin::get()->configure(...)` changes the options later, with the arguments of `make()`: only those passed change.
- `$fortress->hasPlugin()` and `$fortress->getPlugin()` take the class of the plugin or its ID. A subclass counts as the plugin, so you may extend one.

To make one of your own, see [writing a plugin](writing-plugins.md).

## The plugins of Guardian

| Package                                                                                                                               |                                                                                                 |
| ------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| [`laravel-guardian-account`](https://github.com/datalogix/laravel-guardian-account/blob/main/docs/account.md)                         | Profile, password update and e-mail change pages                                                |
| [`laravel-guardian-activity`](https://github.com/datalogix/laravel-guardian-activity/blob/main/docs/activity.md)                      | The account events, kept and listed to the user                                                 |
| [`laravel-guardian-br`](https://github.com/datalogix/laravel-guardian-br/blob/main/docs/br.md)                                        | Logging in with a CPF or a CNPJ, and their validation rules                                     |
| [`laravel-guardian-devices`](https://github.com/datalogix/laravel-guardian-devices/blob/main/docs/devices.md)                         | The browsers each user logged in from, and the logins from a new one                            |
| [`laravel-guardian-email-login`](https://github.com/datalogix/laravel-guardian-email-login/blob/main/docs/email-login.md)             | Logging in with a link or a code sent by e-mail                                                 |
| [`laravel-guardian-invitations`](https://github.com/datalogix/laravel-guardian-invitations/blob/main/docs/invitations.md)             | Accounts made by the application, whose users choose the password from a link                   |
| [`laravel-guardian-notifications`](https://github.com/datalogix/laravel-guardian-notifications/blob/main/docs/notifications.md)       | The security events, sent to the user by e-mail or another way                                  |
| [`laravel-guardian-oauth`](https://github.com/datalogix/laravel-guardian-oauth/blob/main/docs/oauth.md)                               | Logging in and registering with a Laravel Socialite provider, and a page to link or unlink them |
| [`laravel-guardian-passkeys`](https://github.com/datalogix/laravel-guardian-passkeys/blob/main/docs/passkeys.md)                      | Logging in with a passkey, like the fingerprint or the face, instead of the password            |
| [`laravel-guardian-password-policy`](https://github.com/datalogix/laravel-guardian-password-policy/blob/main/docs/password-policy.md) | Forced password changes, expiring passwords, password history and breached password checks      |
| [`laravel-guardian-privacy`](https://github.com/datalogix/laravel-guardian-privacy/blob/main/docs/privacy.md)                         | Data export, account deletion, inactive accounts and terms acceptance                           |
| [`laravel-guardian-sessions`](https://github.com/datalogix/laravel-guardian-sessions/blob/main/docs/sessions.md)                      | The active sessions of a user, and logging the others out                                       |
| [`laravel-guardian-two-factor`](https://github.com/datalogix/laravel-guardian-two-factor/blob/main/docs/two-factor.md)                | Authenticator apps, e-mail and SMS codes, recovery codes and trusted devices                    |

## The options of a page

The options of each page start with its key in camelCase. For the `change-email` page of the [account plugin](https://github.com/datalogix/laravel-guardian-account/blob/main/docs/account.md):

| Option                   |                                                                   |
| ------------------------ | ----------------------------------------------------------------- |
| `changeEmail`            | `true` or `false` turns the page on or off                        |
| `changeEmailRouteAction` | Your own Livewire component or controller, or `false` for no page |
| `changeEmailRouteSlug`   | The path of the page                                              |
| `changeEmailRouteName`   | The name of its route                                             |
| `changeEmailResponse`    | What is returned once done: a `Responsable` class or a closure    |
| `changeEmailMaxAttempts` | Attempts allowed, or `false` for no limit                         |
| `changeEmailLayout`      | The layout of the page                                            |
| `changeEmailAliases`     | Other paths that redirect to it, like `['account/new-email']`     |

Any of them but the first turns the page on too. A page without one of these says so in the documentation of its plugin.

## Publishing

Plugins publish with the tags of Guardian, so one command brings the files of them all: `guardian-views`, `guardian-inertia-vue`, `guardian-inertia-react` and `guardian-migrations`. The Livewire views are those of tallkit when it is installed, and plain Blade otherwise.

Each plugin has tags of its own for its config, when it has one, and its translations, which go to `lang/vendor/guardian-{plugin}`. All come in English and Brazilian Portuguese:

```bash
php artisan vendor:publish --tag=guardian-sessions-config
php artisan vendor:publish --tag=guardian-sessions-lang
```

## Changing a notification

Bind a subclass of the notification, keeping the names of the parameters of the constructor:

```php
use Datalogix\GuardianEmailLogin\Notifications\EmailLoginNotification;
use Illuminate\Notifications\Messages\MailMessage;

class AcmeEmailLogin extends EmailLoginNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return parent::toMail($notifiable)->subject('Your Acme login link');
    }
}

$this->app->bind(EmailLoginNotification::class, AcmeEmailLogin::class);
```
