# Introduction

Authentication for Laravel: login, registration, password reset, and e-mail verification, with a Livewire or an Inertia front-end, and [plugins](plugins.md) for the rest.

## Features

- 🔑 **Login & logout** with remember-me, limits [per IP address and per account](login.md#failed-attempts)
- 📝 **[Registration](login.md#registration)** by e-mail, username, a `login` column or [the identifier of a plugin](writing-plugins.md#identifiers), like a CPF, with fields of your own
- 🔁 **[Passwords](passwords.md)**: reset and confirmation (the update page comes with the [account plugin](https://github.com/datalogix/laravel-guardian-account/blob/main/docs/account.md))
- ✉️ **[E-mail verification](login.md#e-mail-verification)**
- 👤 **[Logged-in users](users.md)**: sessions, what happens to an account, deleted users, and [logging a user out everywhere](users.md#logging-a-user-out-everywhere)
- 🚨 **[Security events](users.md#security-events)**, for the plugins to tell the users
- 🧩 **[Plugins](plugins.md)**: add features from [the plugins of Guardian](plugins.md#the-plugins-of-guardian) (account pages, two-factor, social login, sessions, devices, activity...), or your own, through the extension points of Guardian ([authentication steps, logged-in requirements and session checks](writing-plugins.md#logging-in), account events...), with base classes and a [test case](plugin-testing.md) to write them
- 🏰 **[Multiple fortresses](fortresses.md)**: independent sets of pages per guard, domain or path, with a Livewire or an Inertia front-end, listed by `php artisan about`
- 🧰 **[Artisan commands](fortresses.md#commands)** to install, log out and prune
- 🇧🇷 **[Brazilian Portuguese translation](fortresses.md#translations)**
