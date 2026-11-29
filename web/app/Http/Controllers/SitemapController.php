<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Alternatives;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = collect(['home', 'costs', 'privacy', 'terms', 'delete-account'])
            ->map(fn (string $name): string => route($name))
            ->merge(array_map(fn (string $slug): string => route('alternatives.show', $slug), Alternatives::slugs()))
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
}
