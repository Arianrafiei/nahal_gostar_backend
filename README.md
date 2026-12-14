<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Organization roles and permissions

The API uses organization-scoped RBAC:

- `permissions` is the central catalog of permission keys.
- `roles` belongs to one organization (`organ_id`); the same role slug can exist in different organizations with different permissions.
- `permission_role` maps permissions to roles.
- `organ_user` maps each user to one organization and one role (`user_id` is unique).
- `users.is_super_admin` grants global access and must only be changed by a trusted database administrator.

Before deployment, take a full database backup and inspect migration state. Run `php artisan migrate:status` first. If an old migration is pending while its table already exists (for example, `create_user` while `users` already exists), stop and reconcile that migration history before running any migration. Do not use `migrate:fresh` on a database containing real data. Once migration status is clean, run:

```bash
php artisan migrate
php artisan db:seed --class=PermissionSeeder
```

The default `organ-manager` role receives the permission catalog. The default `member` role receives only `users.view`. New organizations receive these two system roles automatically. System roles cannot be edited or deleted through the API.

### Permission and role endpoints

All endpoints below require a Sanctum bearer token:

- `GET /api/ar/v1/permissions`
- `GET|POST /api/ar/v1/roles`
- `GET|PUT|PATCH|DELETE /api/ar/v1/roles/{id}`
- `PUT /api/ar/v1/users/{id}/role` (body: `role_id`)

For super-admin role operations, send `organ_id` in the request. Organization users are always restricted to their own organization; sending another user's ID does not bypass this scope.

### Super-admin bootstrap

Do not expose a public API that sets `is_super_admin`. Set it only for a trusted account through a controlled database operation or Tinker, for example:

```php
$user = App\Models\User::where('username', 'YOUR_TRUSTED_USERNAME')->firstOrFail();
$user->is_super_admin = true;
$user->save();
```

Replace the placeholder with the actual trusted account username. Keep the account protected with a strong password and revoke old Sanctum tokens after changing privileges.
