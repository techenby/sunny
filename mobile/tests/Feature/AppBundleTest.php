<?php

use Illuminate\Support\Facades\File;
use Native\Mobile\Support\BundleFileManager;

beforeEach(function () {
    $this->bundle = sys_get_temp_dir().'/sunny-bundle-'.uniqid();

    File::ensureDirectoryExists($this->bundle.'/vendor/nativephp/php-bin/bin/mac');
    File::put($this->bundle.'/vendor/nativephp/php-bin/bin/mac/php', '');
    File::ensureDirectoryExists($this->bundle.'/vendor/nativephp/mobile/src');
    File::put($this->bundle.'/vendor/nativephp/mobile/src/Runtime.php', '');
});

afterEach(fn () => File::deleteDirectory($this->bundle));

it('leaves the desktop PHP binaries out of the app bundle', function () {
    BundleFileManager::removeUnnecessaryFiles($this->bundle, config('nativephp.cleanup_exclude_files'));

    expect($this->bundle.'/vendor/nativephp/php-bin')->not->toBeDirectory()
        ->and($this->bundle.'/vendor/nativephp/mobile/src/Runtime.php')->toBeFile();
});
