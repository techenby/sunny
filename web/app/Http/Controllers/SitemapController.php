<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\URL;

class SitemapController extends Controller
{
    public function __invoke(Router $router): Response
    {
        $urls = collect($router->getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => filled($route->getAction('sitemap')))
            ->flatMap(fn (Route $route): array => $this->urlsFor($route))
            ->map(fn (string $url): string => '    <url><loc>' . e($url) . '</loc></url>')
            ->implode("\n");

        $xml = <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
            {$urls}
            </urlset>
            XML;

        return response($xml, headers: ['Content-Type' => 'application/xml']);
    }

    /** @return list<string> */
    private function urlsFor(Route $route): array
    {
        $parameters = $route->getAction('sitemap');

        $values = is_callable($parameters) ? (array) $parameters() : [[]];

        return array_values(array_map(
            fn (mixed $value): string => URL::toRoute($route, $value, true),
            $values,
        ));
    }
}
