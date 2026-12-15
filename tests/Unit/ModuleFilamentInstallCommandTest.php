<?php

use Coolsam\Modules\Enums\ConfigMode;
use Filament\Panel;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->createTestModule('Blog');
    $this->registerTestPanel(Panel::make()->id('admin')->default());
});

test('install command creates a default panel when mode supports panels', function () {
    config()->set('filament-modules.mode', ConfigMode::PANELS->value);

    $this->artisan('module:filament:install', [
        'module' => 'Blog',
        '--cluster' => true,
    ])
        ->expectsConfirmation('Would you like to create a default Filament panel for this module?', 'yes')
        ->expectsConfirmation('Would you like to create a default Cluster for the module?', 'no')
        ->assertSuccessful();

    $panel = $this->modulesPath() . '/Blog/app/Providers/Filament/BlogPanelProvider.php';

    expect($panel)->toBeFile()
        ->and(File::get($panel))->toContain('namespace Modules\Blog\Providers\Filament;')
        ->and(File::get($panel))->toContain("->id('blog-blog')");
});

test('install command creates a default plugin when mode supports plugins', function () {
    config()->set('filament-modules.mode', ConfigMode::PLUGINS->value);

    $this->artisan('module:filament:install', [
        'module' => 'Blog',
        '--cluster' => true,
    ])
        ->expectsConfirmation('Would you like to create a default Cluster for the module?', 'no')
        ->assertSuccessful();

    $plugin = $this->modulesPath() . '/Blog/app/Filament/BlogPlugin.php';

    expect($plugin)->toBeFile()
        ->and(File::get($plugin))->toContain('namespace Modules\Blog\Filament;');
});

test('install command creates panel then plugin when mode is both', function () {
    config()->set('filament-modules.mode', ConfigMode::BOTH->value);

    $this->artisan('module:filament:install', [
        'module' => 'Blog',
        '--cluster' => true,
    ])
        ->expectsConfirmation('Would you like to create a default Filament panel for this module?', 'yes')
        ->expectsConfirmation('Would you like to create a default Cluster for the module?', 'no')
        ->assertSuccessful();

    expect($this->modulesPath() . '/Blog/app/Providers/Filament/BlogPanelProvider.php')->toBeFile()
        ->and($this->modulesPath() . '/Blog/app/Filament/BlogPlugin.php')->toBeFile();
});

test('install command can skip panel creation when declined', function () {
    config()->set('filament-modules.mode', ConfigMode::PANELS->value);

    $this->artisan('module:filament:install', [
        'module' => 'Blog',
        '--cluster' => true,
    ])
        ->expectsConfirmation('Would you like to create a default Filament panel for this module?', 'no')
        ->expectsConfirmation('Would you like to create a default Cluster for the module?', 'no')
        ->assertSuccessful();

    expect($this->modulesPath() . '/Blog/app/Providers/Filament/BlogPanelProvider.php')->not->toBeFile();
});
