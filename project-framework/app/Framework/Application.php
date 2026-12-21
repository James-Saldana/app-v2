<?php

declare(strict_types=1);

namespace App\Framework;

final class Application
{
    private Container $container;
    private string $basePath;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, DIRECTORY_SEPARATOR);
        $this->container = new Container();
        $this->container->instance(Container::class, $this->container);
        $this->container->instance(self::class, $this);
    }

    public static function create(string $basePath): self
    {
        $application = new self($basePath);
        $application->loadEnvironment();
        $application->loadConfiguration();
        $application->registerServices();
        return $application;
    }

    public function basePath(string $path = ''): string
    {
        return $path === '' ? $this->basePath : $this->basePath . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR);
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function config(): Config
    {
        return $this->container->make(Config::class);
    }

    public function make(string $abstract, array $parameters = []): mixed
    {
        return $this->container->make($abstract, $parameters);
    }

    private function loadEnvironment(): void
    {
        Env::load($this->basePath('.env'));
    }

    private function loadConfiguration(): void
    {
        $config = Config::fromDirectory($this->basePath('config'));
        $this->container->instance(Config::class, $config);
    }

    private function registerServices(): void
    {
        $this->container->singleton(Logger::class, function (Container $container): Logger {
            $config = $container->make(Config::class);
            return new Logger($this->basePath('storage/logs'), (string) $config->get('app.log_level', 'debug'));
        });
        $this->container->singleton(CacheFile::class, function (): CacheFile {
            return new CacheFile($this->basePath('storage/framework/cache'));
        });
        $this->container->singleton(Database::class, function (Container $container): Database {
            $database = new Database($container->make(Config::class)->get('database', []));
            Model::setDatabase($database);
            return $database;
        });
        $this->container->singleton(SessionManager::class, function (Container $container): SessionManager {
            $config = $container->make(Config::class)->get('app.session', []);
            return new SessionManager(
                $this->basePath('storage/framework/sessions'),
                (string) ($config['name'] ?? 'framework_session'),
                (int) ($config['lifetime'] ?? 120),
                (bool) ($config['secure'] ?? false),
                (bool) ($config['http_only'] ?? true),
                (string) ($config['same_site'] ?? 'Lax')
            );
        });
        $this->container->singleton(AuthManager::class, function (Container $container): AuthManager {
            $config = $container->make(Config::class);
            return new AuthManager(
                $container->make(SessionManager::class),
                $container,
                (string) $config->get('app.auth_model', 'App\\Models\\User'),
                (string) $config->get('app.key', ''),
                (bool) $config->get('app.session.secure', false)
            );
        });
        $this->container->singleton(View::class, function (): View {
            return new View($this->basePath('views'));
        });
        $this->container->singleton(Router::class, function (): Router {
            $router = new Router();
            $router->load($this->basePath('routes/web.php'));
            return $router;
        });
        $this->container->singleton(Kernel::class, function (Container $container): Kernel {
            return new Kernel($container, $container->make(Router::class), $container->make(Config::class)->get('app.middleware', []));
        });
        $this->container->singleton(ExceptionHandler::class, function (Container $container): ExceptionHandler {
            return new ExceptionHandler($container->make(Logger::class), (bool) $container->make(Config::class)->get('app.debug', false));
        });
        $this->container->make(Database::class);
    }
}
