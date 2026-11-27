<?php

use Illuminate\Foundation\Application;

$app = new Application(
    dirname(__DIR__)
);

$app->singleton(
    Illuminate\Contracts\Http\Kernel::class,
    App\Http\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    App\Console\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Debug\ExceptionHandler::class,
    App\Exceptions\Handler::class
);

// Bind config early so it's available during bootstrapping
$app->singleton('config', function () {
    return new \Illuminate\Config\Repository([]);
});

// Set facade application early so facades work during error handling
\Illuminate\Support\Facades\Facade::setFacadeApplication($app);

return $app;