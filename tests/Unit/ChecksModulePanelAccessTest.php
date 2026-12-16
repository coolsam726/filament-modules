<?php

use Coolsam\Modules\Access\ModuleAccessManager;
use Coolsam\Modules\Tests\Support\AccessTestUser;
use Coolsam\Modules\Traits\ChecksModulePanelAccess;
use Filament\Panel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('module_access_grants');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->string('email')->nullable();
        $table->timestamps();
    });

    Schema::create('module_access_grants', function (Blueprint $table) {
        $table->id();
        $table->string('module_name')->index();
        $table->morphs('grantee');
        $table->timestamps();
        $table->unique(['module_name', 'grantee_type', 'grantee_id'], 'module_access_grants_unique');
    });

    config()->set('filament-modules.access.enabled', true);
    config()->set('filament-modules.access.user_model', AccessTestUser::class);
});

test('checks module panel access allows host panels', function () {
    $user = new class extends AccessTestUser
    {
        use ChecksModulePanelAccess;
    };
    $user->forceFill(['name' => 'Host', 'email' => 'host@example.com'])->save();

    $panel = Panel::make()->id('admin')->path('admin');

    expect($user->canAccessPanel($panel))->toBeTrue();
});

test('checks module panel access defers to module access manager', function () {
    $this->createTestModule('Crm', enabled: true);

    $user = new class extends AccessTestUser
    {
        use ChecksModulePanelAccess;
    };
    $user->forceFill(['name' => 'Jane', 'email' => 'jane@example.com'])->save();

    $panel = Panel::make()->id('crm')->path('crm');

    expect($user->canAccessPanel($panel))->toBeFalse();

    app(ModuleAccessManager::class)->grant('Crm', $user);

    expect($user->canAccessPanel($panel))->toBeTrue();
});
