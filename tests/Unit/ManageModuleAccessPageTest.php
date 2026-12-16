<?php

use Coolsam\Modules\Filament\Pages\ManageModuleAccess;
use Coolsam\Modules\Tests\Support\AccessTestUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    config()->set('filament-modules.access.enabled', true);
    config()->set('filament-modules.access.manage_permission', 'manage-module-access');
});

test('manage module access page requires feature flag and manage gate', function () {
    Gate::define('manage-module-access', fn () => true);

    expect(ManageModuleAccess::canAccess())->toBeFalse();

    $user = new AccessTestUser;
    Auth::login($user);

    expect(ManageModuleAccess::canAccess())->toBeTrue()
        ->and(ManageModuleAccess::shouldRegisterNavigation())->toBeTrue();

    config()->set('filament-modules.access.enabled', false);

    expect(ManageModuleAccess::canAccess())->toBeFalse();
});

test('manage module access page denies when gate fails', function () {
    Gate::define('manage-module-access', fn () => false);
    Auth::login(new AccessTestUser);

    expect(ManageModuleAccess::canAccess())->toBeFalse();
});

test('access tabs are independent — only the active tab is considered current', function () {
    $page = new ManageModuleAccess;
    $page->accessTab = 'by_module';

    $isAccessTab = new ReflectionMethod(ManageModuleAccess::class, 'isAccessTab');
    $isAccessTab->setAccessible(true);

    expect($isAccessTab->invoke($page, 'by_module'))->toBeTrue()
        ->and($isAccessTab->invoke($page, 'by_user'))->toBeFalse();

    $page->accessTab = 'by_user';

    expect($isAccessTab->invoke($page, 'by_user'))->toBeTrue()
        ->and($isAccessTab->invoke($page, 'by_module'))->toBeFalse();

    $accessTabKeys = new ReflectionMethod(ManageModuleAccess::class, 'accessTabKeys');
    $accessTabKeys->setAccessible(true);

    expect($accessTabKeys->invoke($page, false))->toBe(['by_module', 'by_user'])
        ->and($accessTabKeys->invoke($page, true))->toBe(['by_module', 'by_team', 'exceptions']);
});
