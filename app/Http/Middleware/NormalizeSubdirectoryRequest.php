<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class NormalizeSubdirectoryRequest
{
    public function handle(Request $request, Closure $next)
    {
        $basePath = rtrim((string) parse_url(config('app.url'), PHP_URL_PATH), '/');
        $path = $request->getPathInfo();

        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath.'/'))) {
            $path = substr($path, strlen($basePath)) ?: '/';
            $query = parse_url($request->getRequestUri(), PHP_URL_QUERY);
            $server = $request->server->all();
            $server['REQUEST_URI'] = $path.($query !== null ? '?'.$query : '');

            $request = $request->duplicate(server: $server);
        }

        return $next($request);
    }
}
