## Laravel Guardian

Guardian (`datalogix/laravel-guardian`) gives the application its authentication pages (login, logout, registration, password reset and confirmation, e-mail verification) with a Livewire or an Inertia (Vue or React) front-end, as a small core extended by plugins (`datalogix/laravel-guardian-*`).

- A fortress is one set of pages bound to a guard. Register each in the `boot()` of a service provider; exactly one is the default. A guard other than `web`, like `->guard('admin')`, must exist in `config/auth.php`.
- Always say login, register and logout (never sign in, sign up or sign out), in code and texts.
- Fluent methods change only what they are given, so presets (`basic()`, `admin()`, `product()`) and later calls combine in any order. Presets turn on core features only, never plugins or middleware.
- `Guardian::` calls go to the fortress of the request, or the default one; `Guardian::getFortress('admin')` reaches another. Configure a fortress where it is registered, never through the facade.
- Users log in with `->identifierType(...)`: `Identifier::Email` (default), `Identifier::Username` or `Identifier::LoginName` (`Datalogix\Guardian\Enums\Identifier`), or one a package registers, like `'cpf'` of `laravel-guardian-br`. Its column must exist on the users table.
- Protect the application's own routes with `getAuthenticatedMiddleware()`: logged in to the fortress's guard, its sessions checked, its logged-in requirements met (e-mail verification, a plugin's terms or password change...) and the middleware plugins add (like the two-factor setup), in order; `Guardian::getFortress('admin')->getAuthenticatedMiddleware()` for another fortress.
- Inertia: `->inertia()` on a fortress (or `GUARDIAN_FRAMEWORK=inertia`), with the app's `->middleware([HandleInertiaRequests::class])`, and publish the pages (`php artisan vendor:publish --tag=guardian-inertia-vue`, or `guardian-inertia-react`) to `resources/js/pages/Guardian`.
- Publish tags: `guardian-config`, `guardian-views` (Livewire views of Guardian and its plugins), `guardian-lang` (to `lang/vendor/guardian`), `guardian-migrations` (those of the plugins). Texts are English keys with a `pt_BR` translation.
- Plugins are added with `->plugin(SomePlugin::make(option: ...))`, with named arguments only.
- To change what a page does, bind a subclass of its action (`Datalogix\Guardian\Actions\*`) or response (`Datalogix\Guardian\Http\Responses\*`).
- Commands: `guardian:install [--preset=] [--stack=]` registers a first fortress; `guardian:logout {users*} [--fortress=] [--id]` logs users out everywhere; `guardian:prune [--days=name=N]` runs daily, pruning what the plugins keep. `php artisan about` lists the fortresses, their features and plugins.
- Plugins (`datalogix/laravel-guardian-*`): `account` (profile, password update, e-mail change), `activity` (account events kept and listed), `devices` (known browsers; required on the fortress for the new-device events of `activity` and `notifications`), `email-login` (link or code by e-mail), `invitations`, `notifications` (security events by e-mail), `oauth` (Socialite), `passkeys` (log in with a passkey), `password-policy` (forced change, history, breached passwords), `privacy` (data export, account deletion, terms), `sessions` (active sessions), `two-factor`; `br` registers the CPF and CNPJ identifiers.

@verbatim
```php
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

// boot() of a service provider
Guardian::registerFortress(Fortress::make()->product()->default());
Guardian::registerFortress(Fortress::make()->admin()->guard('admin'));

// routes/web.php
Route::middleware(['web', ...Guardian::getAuthenticatedMiddleware()])->group(...);
Route::middleware(['web', ...Guardian::getAuthenticatedMiddleware(), Guardian::getPasswordConfirmationMiddleware()])->group(...);
Route::middleware(['web', ...Guardian::getFortress('admin')->getAuthenticatedMiddleware()])->group(...);
```
@endverbatim
