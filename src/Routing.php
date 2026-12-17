<?php

declare(strict_types=1);

namespace App;

use App\Controller\AppController;

final class Routing
{
    /** @var array<int, array{method: string, pattern: string, controller: class-string<AppController>, action: string, factory: ?callable}> */
    private array $routes = [];

    /** @var array<class-string<AppController>, callable(): AppController> */
    private array $controllerFactories = [];

    /**
     * @param array<class-string<AppController>, callable(): AppController> $controllerFactories
     */
    public function __construct(array $controllerFactories = [])
    {
        foreach ($controllerFactories as $controllerClass => $factory) {
            $this->registerFactory($controllerClass, $factory);
        }
    }

    /**
     * Rejestruje leniwą fabrykę kontrolera na potrzeby wstrzykiwania zależności.
     *
     * @param class-string<AppController> $controllerClass
     * @param callable(): AppController $factory
     */
    public function registerFactory(string $controllerClass, callable $factory): void
    {
        $this->controllerFactories[$controllerClass] = $factory;
    }

    /**
     * @param class-string<AppController> $controllerClass
     * @param ?callable(): AppController $factory
     */
    public function get(string $path, string $controller, string $action, ?callable $factory = null): void
    {
        $this->add('GET', $path, $controller, $action, $factory);
    }

    /**
     * @param class-string<AppController> $controllerClass
     * @param ?callable(): AppController $factory
     */
    public function post(string $path, string $controller, string $action, ?callable $factory = null): void
    {
        $this->add('POST', $path, $controller, $action, $factory);
    }

    private function add(
        string $method,
        string $path,
        string $controller,
        string $action,
        ?callable $factory = null,
    ): void {
        $this->routes[] = [
            'method' => $method,
            'pattern' => $this->createPattern($path),
            'controller' => $controller,
            'action' => $action,
            'factory' => $factory,
        ];
    }

	/* 
	Funkcja dzieli ścieżkę na fragmenty. Zwykłe fragmenty pozostawia bez zmian, 
	a fragment zapisany w klamrach, na przykład {id}, zamienia na nazwany 
	parametr przyjmujący cyfry. Następnie ponownie składa ścieżkę w wyrażenie regularne.
	*/
    private function createPattern(string $path): string
    {
        $parts = explode('/', $path);

        foreach ($parts as &$part) {
            if (str_starts_with($part, '{') && str_ends_with($part, '}')) {
                $parameterName = trim($part, '{}');
                $part = '(?P<' . $parameterName . '>\d+)';
                continue;
            }

            $part = preg_quote($part, '~');
        }
        unset($part);

        return '~^' . implode('/', $parts) . '$~';
    }

    public function dispatch(string $method, string $uri): bool
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            $parameters = array_filter(
                $matches,
                static fn (int|string $key): bool => is_string($key),
                ARRAY_FILTER_USE_KEY,
            );

            $parameters = array_map(
                static fn (string $value): int|string =>
                    ctype_digit($value) ? (int) $value : $value,
                $parameters,
            );

            $controller = $this->resolveController($route['controller'], $route['factory']);

            $controller->{$route['action']}(...$parameters);

            return true;
        }

        return false;
    }

    /**
     * Tworzy instancję kontrolera przez fabrykę trasy, fabrykę klasy albo konstruktor bezargumentowy.
     *
     * @param class-string<AppController> $controllerClass
     * @param ?callable(): AppController $routeFactory
     */
    private function resolveController(string $controllerClass, ?callable $routeFactory = null): AppController
    {
        if ($routeFactory !== null) {
            $controller = $routeFactory();
        } elseif (isset($this->controllerFactories[$controllerClass])) {
            $controller = ($this->controllerFactories[$controllerClass])();
        } else {
            if (!class_exists($controllerClass)) {
                throw new \RuntimeException('Invalid controller');
            }

            $controller = new $controllerClass();
        }

        if (!$controller instanceof AppController) {
            throw new \RuntimeException('Invalid controller');
        }

        return $controller;
    }
}