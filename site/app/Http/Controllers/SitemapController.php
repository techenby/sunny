<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Entry;

class SitemapController
{
    public function __invoke(): Response
    {
        $urls = Entry::query()
            ->whereIn('collection', ['pages', 'alternatives'])
            ->whereStatus('published')
            ->get()
            ->map(fn (EntryContract $entry): ?string => $entry->absoluteUrl())
            ->filter()
            ->sort()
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
