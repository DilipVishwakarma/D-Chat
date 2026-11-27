<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as BaseRouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\RateLimiter;

class RouteServiceProvider extends BaseRouteServiceProvider
{
    /**
     * The namespace for the controller.
     */
    protected $namespace = null;

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function (Router $router) {
            $this->mapWebRoutes($router);
            $this->mapApiRoutes($router);
        });
    }

    /**
     * Define the "web" routes for the application.
     */
    protected function mapWebRoutes(Router $router): void
    {
        $router->group([
            'namespace' => $this->namespace,
            'middleware' => ['web'],
        ], function (Router $router) {
            require base_path('routes/web.php');
        });
    }

    /**
     * Define the "api" routes for the application.
     */
    protected function mapApiRoutes(Router $router): void
    {
        $router->group([
            'namespace' => $this->namespace,
            'prefix' => 'api',
            'middleware' => ['api'],
        ], function (Router $router) {
            require base_path('routes/api.php');
        });
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}