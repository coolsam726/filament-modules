<?php

use Filament\Panel;
use Filament\Widgets\Commands\MakeWidgetCommand;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->createTestModule('Blog');
    $this->registerTestPanel(Panel::make()->id('admin')->default());
});

test('widget command is registered and loads on the installed filament version', function () {
    expect(Artisan::all())->toHaveKey('module:make:filament-widget');
});

test('widget command creates a stats overview widget in the module', function () {
    $this->artisan('module:make:filament-widget', [
        'name' => 'SalesOverview',
        'module' => 'Blog',
        '--panel' => 'admin',
        '--stats-overview' => true,
    ])
        ->expectsConfirmation('Would you like to create this widget in a resource?', 'no')
        ->assertSuccessful();

    $widget = $this->modulesPath() . '/Blog/app/Filament/Widgets/SalesOverview.php';

    expect($widget)->toBeFile()
        ->and(File::get($widget))->toContain('namespace Modules\Blog\Filament\Widgets;');
});

test('widget command creates a javascript rendered widget in the module', function () {
    $renderer = resource_path('js/modules/blog/filament/widgets/sales-chart.jsx');

    // Filament reads the installed Vite version before it writes a renderer.
    File::ensureDirectoryExists(base_path('node_modules/vite'));
    File::put(base_path('node_modules/vite/package.json'), json_encode(['name' => 'vite', 'version' => '7.0.0']));

    try {
        $this->artisan('module:make:filament-widget', [
            'name' => 'SalesChart',
            'module' => 'Blog',
            '--panel' => 'admin',
            '--react' => true,
            '--skip-install' => true,
            '--skip-build' => true,
        ])
            ->expectsConfirmation('Would you like to create this widget in a resource?', 'no')
            ->assertSuccessful();

        expect($this->modulesPath() . '/Blog/app/Filament/Widgets/SalesChart.php')->toBeFile()
            ->and($renderer)->toBeFile();
    } finally {
        File::deleteDirectory(resource_path('js/modules'));
        File::deleteDirectory(base_path('node_modules'));
    }
})->skip(
    fn (): bool => ! method_exists(MakeWidgetCommand::class, 'configureRendererLocation'),
    'JavaScript rendered widgets need Filament 5.11 or later',
);
