<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\Console\Input\ArgvInput;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontReport = [
        //
    ];

    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    protected function shouldReturnJson($request, Throwable $e)
    {
        if ($request instanceof ArgvInput) {
            return false;
        }

        return parent::shouldReturnJson($request, $e);
    }

    protected function prepareResponse($request, Throwable $e)
    {
        if ($request instanceof ArgvInput) {
            fwrite(STDERR, $e->getMessage().PHP_EOL);
            exit(1);
        }

        return parent::prepareResponse($request, $e);
    }
}