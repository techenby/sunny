<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\SunnyApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AppRedirectController
{
    public function __invoke(Request $request): RedirectResponse
    {
        return self::to($request, permanent: true);
    }

    public static function to(Request $request, bool $permanent = false): RedirectResponse
    {
        $url = SunnyApp::url($request->path() === '/' ? '' : $request->path());

        if (filled($request->getQueryString())) {
            $url .= '?' . $request->getQueryString();
        }

        $status = match (true) {
            $request->isMethodSafe() && $permanent => 301,
            $request->isMethodSafe() => 302,
            $permanent => 308,
            default => 307,
        };

        return redirect()->away($url, $status);
    }
}
