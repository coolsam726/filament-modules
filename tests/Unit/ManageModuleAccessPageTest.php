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
