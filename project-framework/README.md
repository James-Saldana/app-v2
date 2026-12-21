# Project Framework

A dependency-free PHP 8.3+ application framework with a small, explicit architecture. It includes routing, controller dispatch, middleware pipelines, dependency injection, configuration, environment loading, sessions, authentication, CSRF protection, rate limiting, validation, file caching, PDO persistence, active-record models, views, and exception handling.

## Requirements

- PHP 8.3 or newer with `strict_types` support
- PDO and either `pdo_mysql` or `pdo_sqlite`
- Write access to `storage/logs`, `storage/framework/cache`, and `storage/framework/sessions`

No Composer packages are required. The front controller registers a small PSR-4-style autoloader for the `App\\` namespace.

## Quick start

1. Copy `project-framework` into your application directory.
2. Copy `.env.example` to `.env` and set a strong random `APP_KEY`:

   ```bash
   php -r "echo 'base64:' . base64_encode(random_bytes(32)), PHP_EOL;"
   ```

3. Create a database and the example users table. MySQL example:

   ```sql
   CREATE TABLE users (
       id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
       name VARCHAR(100) NOT NULL,
       email VARCHAR(255) NOT NULL UNIQUE,
       password VARCHAR(255) NOT NULL,
       created_at TIMESTAMP NULL,
       updated_at TIMESTAMP NULL
   );
   ```

   For a local SQLite database, set `DB_CONNECTION=sqlite` and `DB_DATABASE=/absolute/path/to/framework.sqlite`, then create the same table using SQLite types.
4. Point the web server document root at `public/`, so `public/index.php` is the only public entry point. For local development only, run:

   ```bash
   php -S 127.0.0.1:8000 -t public public/index.php
   ```

   For Apache or Nginx, rewrite unknown paths to `public/index.php` and keep `app/`, `config/`, `storage/`, and `views/` outside the public document root.

5. Open `http://127.0.0.1:8000/register`, create an account, and use the dashboard and profile pages.

## Configuration

Configuration files are in `config/`. Existing server and environment variables take precedence over values loaded from `.env`; `.env` values are used when no external value exists.

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_ENV` | `production` | Application environment |
| `APP_DEBUG` | `false` | Show exception details only when enabled |
| `APP_KEY` | empty | HMAC secret for signed remember-me cookies |
| `SESSION_SECURE_COOKIE` | `false` | Set to `true` when served exclusively over HTTPS |
| `DB_CONNECTION` | `mysql` | Selected PDO connection |
| `DB_HOST` | `127.0.0.1` | MySQL host |
| `DB_DATABASE` | `framework` | Database name or SQLite file |
| `DB_USERNAME` | `root` | Database user |
| `DB_PASSWORD` | empty | Database password |

Keep `APP_DEBUG=false` in production. Use HTTPS and set `SESSION_SECURE_COOKIE=true` in production.

## Request lifecycle

`public/index.php` captures the request, boots the application, and sends the response through `Kernel`. The kernel matches a route, runs global middleware followed by route middleware, and dispatches the controller action through the container.

The default global middleware is:

1. `StartSessionMiddleware` starts the session and attaches it to the request.
2. `CsrfMiddleware` validates the token on state-changing requests.

`AuthMiddleware`, `GuestMiddleware`, and `RateLimitMiddleware` are attached to the routes in `routes/web.php`.

## Routing and controllers

Routes accept closures using traditional `function()` syntax or controller arrays:

```php
$router->get('/health', function (): Response {
    return Response::json(['status' => 'ok']);
});

$router->get('/users/{id}', [UserController::class, 'show']);
```

A controller action can type-hint `Request`, a form request, route parameters, or container services:

```php
final class UserController extends Controller
{
    public function show(Request $request): Response
    {
        $user = User::find($request->route('id'));
        if (!$user instanceof User) {
            throw new HttpException(404, 'User Not Found');
        }

        return $this->json($user->toArray());
    }
}
```

HTML forms can submit `PATCH`, `PUT`, or `DELETE` by sending a hidden `_method` field with a normal POST request.

## Validation

Form requests define rules and optional authorization and messages:

```php
final class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ];
    }
}
```

Calling `validate()` returns only validated fields and throws `ValidationException` on failure. Web requests are redirected back with flashed errors and old input; JSON requests receive a `422` response. Password fields are excluded from flashed input.

Available rules include `required`, `nullable`, `string`, `array`, `integer`, `numeric`, `boolean`, `email`, `url`, `accepted`, `confirmed`, `same`, `different`, `in`, `min`, `max`, and `unique`.

## Models and database

Extend `Model` and define `$table`, `$fillable`, and optionally `$hidden`:

```php
final class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = ['name', 'email', 'password'];
    protected array $hidden = ['password'];
}
```

Examples:

```php
$user = User::create([
    'name' => 'Ada',
    'email' => 'ada@example.com',
    'password' => password_hash('a-strong-password', PASSWORD_DEFAULT),
]);

$user = User::query()->where('email', 'ada@example.com')->first();
$user->fill(['name' => 'Ada Lovelace'])->save();
```

All values are passed through PDO prepared statements. Table and column identifiers are allowlisted by a strict identifier parser. Use `Database::transaction(function (PDO $pdo) { ... })` for multi-write transactions.

## Views

Views use normal PHP templates and are escaped with `View::e()`:

```php
<p><?= View::e($user->getAttribute('name')) ?></p>
```

The example layouts compose `views/layouts/default.php`; forms include the session CSRF token automatically through the controller's view data.

## Caching and logging

`CacheFile` stores serialized values in `storage/framework/cache` with atomic file replacement and TTL support:

```php
$value = $cache->remember('reports/latest', function (): array {
    return ['generated' => time()];
}, 300);
```

Logs are written to `storage/logs/app.log`. Configure the minimum level with `LOG_LEVEL=debug`, `info`, `notice`, `warning`, `error`, `critical`, `alert`, or `emergency`.

## Security checklist

- Keep the front controller as the only public PHP entry point.
- Use prepared statements and strict identifier validation for database access.
- Hash passwords with `password_hash()` and verify them with `password_verify()`.
- Keep CSRF middleware enabled for browser state-changing requests.
- Use HTTPS, secure session cookies, and a strong `APP_KEY` in production.
- Restrict storage directory permissions to the application user.
- Never enable debug output or expose stack traces in production.

## Verification

From the `project-framework` directory, lint every PHP file with PHP 8.3+:

```bash
find app config public routes views -name '*.php' -print0 | xargs -0 -n1 php -l
```
