<?php

use Datalogix\Guardian\Enums\Framework;

return [
    /**
     * 🖥️ Front-end.
     *
     * Renders the bundled pages: `Framework::Livewire` (default) or `Framework::Inertia`.
     * A fortress can use another one with `->livewire()` or `->inertia()`.
     */
    'framework' => Framework::tryFrom((string) env('GUARDIAN_FRAMEWORK')) ?? Framework::Livewire,

    /**
     * 🧱 Route Middleware.
     *
     * Applied to the routes of every fortress, before the ones of `->middleware()`.
     * Keep `web`: without it the pages lose their session and CSRF protection.
     */
    'middleware' => ['web'],

    /**
     * ⚡️ Livewire Component Cache.
     *
     * Where `php artisan guardian:cache-components` writes the components of each fortress.
     * Run the command again after changing it.
     */
    'livewire' => [
        'cache_path' => env('GUARDIAN_LIVEWIRE_CACHE_PATH', base_path('bootstrap/cache/guardian')),
    ],

    /**
     * 🗄️ Migrations.
     *
     * Runs the migrations of the features your fortresses use.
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
     * - `users` – Tables that get the user columns of the plugins. `null` uses the table of the model
     *   each fortress signs in; or list table names and model classes.
     *
     * Don't rename the tables after migrating: the rollback reads these names.
     */
    'tables' => [
        'users' => null,
    ],

    /**
     * 🚦 Cache Store.
     *
     * Keeps the security counters, like rate limits, of Guardian and of its plugins.
     * Must be shared by every server and count atomically (redis, database, memcached...),
     * or the limits can be bypassed. `null` uses the application's stores.
     */
    'cache_store' => env('GUARDIAN_CACHE_STORE'),

    /**
     * ✉️ Queues.
     *
     * Where the plugins queue their e-mails (`null` uses the defaults).
     * `codes`: what expires within minutes, like links and codes.
     * Use a queue slower jobs don't hold up, or the `sync` connection.
     * `mail`: the rest, like those telling of the security events.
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
     * `guardian:prune` deletes, every day, what the tables of the plugins no longer need. Set `schedule` to
     * `false` to schedule it yourself.
     */
    'prune' => [
        'schedule' => (bool) env('GUARDIAN_PRUNE', true),
    ],

    /**
     * 🗑️ Deleted Users.
     *
     * Deletes what the plugins keep about a user, once the user model is deleted, or force deleted with soft
     * deletes: a soft deleted one loses only the secrets the plugins keep.
     * Set to `false` to call `Guardian::forgetUser($user)` yourself.
     */
    'forget_deleted_users' => (bool) env('GUARDIAN_FORGET_DELETED_USERS', true),
];
