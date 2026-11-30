<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Controllers\AppRedirectController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectMissingPagesToApp
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 404 || ! $request->isMethodSafe() || $this->isControlPanel($request) || $request->is('404')) {
            return $response;
        }

        return AppRedirectController::to($request);
    }

    private function isControlPanel(Request $request): bool
    {
        $cp = trim((string) config('statamic.cp.route', 'cp'), '/');

        return $request->is($cp, $cp . '/*');
    }
}
