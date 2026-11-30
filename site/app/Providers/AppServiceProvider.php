<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Mechanisms\FrontendAssets\FrontendAssets;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;
use Statamic\StaticSite\SSG;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            View::creator(['components.layouts.marketing', 'components.layouts.guest'], function (): void {
                $assets = app(FrontendAssets::class);
                $assets->hasRenderedScripts = false;
                $assets->hasRenderedStyles = false;
            });
        }

        SSG::after(function (): void {
            $destination = config('statamic.ssg.destination');
            $minified = ! config('app.debug');

            $scripts = [
                base_path('vendor/livewire/flux-pro/dist/' . ($minified ? 'flux.min.js' : 'flux.js')) => $minified ? '/flux/flux.min.js' : '/flux/flux.js',
                base_path('vendor/livewire/livewire/dist/' . ($minified ? 'livewire.min.js' : 'livewire.js')) => EndpointResolver::scriptPath($minified),
            ];

            foreach ($scripts as $source => $path) {
                File::ensureDirectoryExists(dirname($destination . $path));
                File::copy($source, $destination . $path);
            }
        });
    }
}
