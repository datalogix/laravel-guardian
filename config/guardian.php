<?php

return [
    /**
     * 🖥️ Front-end.
     *
     * Renders the bundled pages: `livewire` (default) or `inertia`, or a case of `Datalogix\Guardian\Enums\Framework`.
     * A fortress can use another one with `->livewire()` or `->inertia()`.
     */
    'framework' => env('GUARDIAN_FRAMEWORK', 'livewire'),

    /**
     * 🧱 Route Middleware.
     *
     * Applied to the routes of every fortress, before the ones of `->middleware()`.
     * Keep `web`: without it the pages lose their session and CSRF protection.
     */
    'middleware' => ['web'],

    /**
     * ⚡️ Livewire.
     *
     * - `assets` – The Vite entry points the plain Blade layouts load, like `['resources/css/app.css']`; add
     *   Guardian's views to the sources of Tailwind. `null` loads none, and so does a build not made yet (no
     *   manifest and no dev server). The tallkit layouts load their own.
     */
    'livewire' => [
        'assets' => null,
    ],

    /**
     * 🗄️ Migrations.
     *
     * Runs the migrations of the plugins your fortresses use.
     * Set to `false` after publishing them (`--tag=guardian-migrations`), so they don't run twice.
     */
    'migrations' => (bool) env('GUARDIAN_MIGRATIONS', true),

    /**
     * 🔌 Database Connection.
     *
     * Connection of the tables of the plugins (`null` uses the default).
     * The user columns stay on the connection of each users table.
     */
    'database_connection' => env('GUARDIAN_DB_CONNECTION'),

    /**
     * 📋 Tables.
     *
     * - `users` – Tables that get the user columns of the plugins. `null` (or `[]`) uses the tables of the
     *   models of the fortresses using each plugin, or else `users`; or list table names and model classes.
     *
     * Don't rename the tables after migrating: the rollback reads these names.
     */
    'tables' => [
        'users' => null,
    ],

    /**
     * 🚦 Cache Store.
     *
     * Keeps what Guardian and its plugins check on every server: rate limits, login links and codes, two-factor
     * codes (sent and already used), revoked sessions and the lock of the recovery codes. Must be shared by every
     * server and count atomically (redis, database, memcached...), or the limits can be bypassed and the links,
     * codes and revocations fail. `null` uses `cache.limiter` for the rate limits and the default store for the rest.
     */
    'cache_store' => env('GUARDIAN_CACHE_STORE'),

    /**
     * ✉️ Queues.
     *
     * Where the plugins queue their e-mails and jobs (`null` uses the defaults).
     *
     * - `codes` – What expires within minutes, like links and codes: use a queue slower jobs don't hold up, or
     *   the `sync` connection.
     * - `mail` – The rest, like the e-mails telling of the security events, and the data export of the privacy
     *   plugin, which can take long.
     */
    'queues' => [
        'codes' => [
            'connection' => env('GUARDIAN_CODES_QUEUE_CONNECTION'),
            'queue' => env('GUARDIAN_CODES_QUEUE'),
        ],
        'mail' => [
            'connection' => env('GUARDIAN_MAIL_QUEUE_CONNECTION'),
            'queue' => env('GUARDIAN_MAIL_QUEUE'),
        ],
    ],

    /**
     * 🧹 Pruning.
     *
     * `guardian:prune` runs, every day while a fortress has something to prune, what the plugins prune: what their
     * tables no longer need, or more, like the inactive accounts of the privacy plugin. Only one server runs it,
     * which needs a default cache store with atomic locks. Set `schedule` to `false` to schedule it yourself.
     */
    'prune' => [
        'schedule' => (bool) env('GUARDIAN_PRUNE_SCHEDULE', true),
    ],

    /**
     * 🗑️ Deleted Users.
     *
     * Deletes what the plugins keep about a user, once the user model is deleted, or force deleted with soft
     * deletes: a soft deleted one loses only the secrets the plugins keep. The privacy plugin reads it too, for an
     * account it anonymizes instead of deleting. Set to `false` to call `Guardian::forgetUser($user)` yourself.
     */
    'forget_deleted_users' => (bool) env('GUARDIAN_FORGET_DELETED_USERS', true),
];
