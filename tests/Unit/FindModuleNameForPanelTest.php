<?php

use Coolsam\Modules\Facades\FilamentModules;
use Filament\Panel;

test('find module name for panel uses the first path segment', function () {
    $this->createTestModule('Crm', enabled: true);

    $panel = Panel::make()->id('crm')->path('crm');
    $nested = Panel::make()->id('crm-sales')->path('crm/sales');
    $host = Panel::make()->id('admin')->path('admin');
    $empty = Panel::make()->id('root')->path('/');

    expect(FilamentModules::findModuleNameForPanel($panel))->toBe('Crm')
        ->and(FilamentModules::findModuleNameForPanel($nested))->toBe('Crm')
        ->and(FilamentModules::findModuleNameForPanel($host))->toBeNull()
        ->and(FilamentModules::findModuleNameForPanel($empty))->toBeNull();
});
