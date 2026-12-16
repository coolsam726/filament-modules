<?php

use Coolsam\Modules\Access\ModuleAccessManager;
use Coolsam\Modules\Models\ModuleAccessGrant;
use Coolsam\Modules\Tests\Support\AccessTestTeam;
use Coolsam\Modules\Tests\Support\AccessTestUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('module_access_grants');
    Schema::dropIfExists('users');
    Schema::dropIfExists('teams');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->string('email')->nullable();
        $table->timestamps();
    });

    Schema::create('teams', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('module_access_grants', function (Blueprint $table) {
        $table->id();
        $table->string('module_name')->index();
        $table->morphs('grantee');
        $table->timestamps();
        $table->unique(['module_name', 'grantee_type', 'grantee_id'], 'module_access_grants_unique');
    });

    config()->set('filament-modules.access.enabled', false);
    config()->set('filament-modules.access.user_model', AccessTestUser::class);
    config()->set('filament-modules.access.team_model', null);
    config()->set('filament-modules.access.bypass_permission', null);
    config()->set('filament-modules.access.manage_permission', 'manage-module-access');

    Gate::define('manage-module-access', fn () => false);
});

test('allows all globally enabled modules when access feature is off', function () {
    $this->createTestModule('Blog', enabled: true);
    $manager = app(ModuleAccessManager::class);

    expect($manager->allows('Blog'))->toBeTrue();
});

test('denies globally disabled modules even when access feature is off', function () {
    $this->createTestModule('Blog', enabled: false);
    $manager = app(ModuleAccessManager::class);

    expect($manager->allows('Blog'))->toBeFalse();
});

test('when access enabled requires a user grant', function () {
    $this->createTestModule('Blog', enabled: true);
    config()->set('filament-modules.access.enabled', true);

    $user = AccessTestUser::query()->create(['name' => 'Jane', 'email' => 'jane@example.com']);
    $manager = app(ModuleAccessManager::class);

    expect($manager->allows('Blog', $user))->toBeFalse();

    $manager->grant('Blog', $user);

    expect($manager->allows('Blog', $user))->toBeTrue()
        ->and(ModuleAccessGrant::query()->count())->toBe(1);
});

test('team grant allows when current tenant is granted', function () {
    $this->createTestModule('Crm', enabled: true);
    config()->set('filament-modules.access.enabled', true);
    config()->set('filament-modules.access.team_model', AccessTestTeam::class);

    $user = AccessTestUser::query()->create(['name' => 'Jane', 'email' => 'jane@example.com']);
    $team = AccessTestTeam::query()->create(['name' => 'Acme']);
    $manager = app(ModuleAccessManager::class);

    expect($manager->allows('Crm', $user, null))->toBeFalse();
    expect($manager->allows('Crm', $user, $team))->toBeFalse();

    $manager->grant('Crm', $team);

    expect($manager->allows('Crm', $user, $team))->toBeTrue()
        ->and($manager->allows('Crm', $user, null))->toBeFalse();
});

test('user or team grant is sufficient union', function () {
    $this->createTestModule('Hr', enabled: true);
    config()->set('filament-modules.access.enabled', true);

    $user = AccessTestUser::query()->create(['name' => 'Sam', 'email' => 'sam@example.com']);
    $team = AccessTestTeam::query()->create(['name' => 'Northwind']);
    $manager = app(ModuleAccessManager::class);

    $manager->grant('Hr', $user);

    expect($manager->allows('Hr', $user, $team))->toBeTrue();
});

test('bypass permission skips allowlist', function () {
    $this->createTestModule('Blog', enabled: true);
    config()->set('filament-modules.access.enabled', true);
    config()->set('filament-modules.access.bypass_permission', 'bypass-modules');

    Gate::define('bypass-modules', fn (AccessTestUser $user) => $user->email === 'admin@example.com');

    $admin = AccessTestUser::query()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
    $member = AccessTestUser::query()->create(['name' => 'Member', 'email' => 'member@example.com']);
    $manager = app(ModuleAccessManager::class);

    expect($manager->allows('Blog', $admin))->toBeTrue()
        ->and($manager->allows('Blog', $member))->toBeFalse();
});

test('syncForGrantee replaces module set', function () {
    $this->createTestModule('Blog', enabled: true);
    $this->createTestModule('Crm', enabled: true);

    $user = AccessTestUser::query()->create(['name' => 'Jane', 'email' => 'jane@example.com']);
    $manager = app(ModuleAccessManager::class);

    $manager->grant('Blog', $user);
    $manager->syncForGrantee($user, ['Crm']);

    expect($manager->grantedModuleNamesFor($user)->all())->toBe(['Crm']);
});

test('syncUsersForModule replaces user grantees for a module', function () {
    $this->createTestModule('Blog', enabled: true);

    $a = AccessTestUser::query()->create(['name' => 'A', 'email' => 'a@example.com']);
    $b = AccessTestUser::query()->create(['name' => 'B', 'email' => 'b@example.com']);
    $c = AccessTestUser::query()->create(['name' => 'C', 'email' => 'c@example.com']);
    $manager = app(ModuleAccessManager::class);

    $manager->grant('Blog', $a);
    $manager->grant('Blog', $b);
    $manager->syncUsersForModule('Blog', [$b, $c]);

    expect($manager->granteeHasGrant('Blog', $a))->toBeFalse()
        ->and($manager->granteeHasGrant('Blog', $b))->toBeTrue()
        ->and($manager->granteeHasGrant('Blog', $c))->toBeTrue();
});

test('syncTeamsForModule replaces team grantees for a module', function () {
    $this->createTestModule('Crm', enabled: true);
    config()->set('filament-modules.access.team_model', AccessTestTeam::class);

    $t1 = AccessTestTeam::query()->create(['name' => 'One']);
    $t2 = AccessTestTeam::query()->create(['name' => 'Two']);
    $manager = app(ModuleAccessManager::class);

    $manager->syncTeamsForModule('Crm', [$t1]);
    expect($manager->granteeHasGrant('Crm', $t1))->toBeTrue();

    $manager->syncTeamsForModule('Crm', [$t2]);
    expect($manager->granteeHasGrant('Crm', $t1))->toBeFalse()
        ->and($manager->granteeHasGrant('Crm', $t2))->toBeTrue();
});

test('modulesFor returns only allowed enabled modules', function () {
    $this->createTestModule('Blog', enabled: true);
    $this->createTestModule('Crm', enabled: true);
    config()->set('filament-modules.access.enabled', true);

    $user = AccessTestUser::query()->create(['name' => 'Jane', 'email' => 'jane@example.com']);
    $manager = app(ModuleAccessManager::class);
    $manager->grant('Blog', $user);

    $names = $manager->modulesFor($user)->map->getName()->all();

    expect($names)->toBe(['Blog']);
});

test('userCanManage checks manage permission gate', function () {
    Gate::define('manage-module-access', fn (AccessTestUser $user) => $user->email === 'admin@example.com');

    $admin = AccessTestUser::query()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
    $member = AccessTestUser::query()->create(['name' => 'Member', 'email' => 'member@example.com']);
    $manager = app(ModuleAccessManager::class);

    expect($manager->userCanManage($admin))->toBeTrue()
        ->and($manager->userCanManage($member))->toBeFalse()
        ->and($manager->userCanManage(null))->toBeFalse();
});

test('hasTeamModel respects config override', function () {
    $manager = app(ModuleAccessManager::class);

    expect($manager->hasTeamModel())->toBeFalse();

    config()->set('filament-modules.access.team_model', AccessTestTeam::class);

    expect($manager->hasTeamModel())->toBeTrue()
        ->and($manager->resolveTeamModel())->toBe(AccessTestTeam::class);
});

test('revoke removes a grant', function () {
    $this->createTestModule('Blog', enabled: true);
    $user = AccessTestUser::query()->create(['name' => 'Jane', 'email' => 'jane@example.com']);
    $manager = app(ModuleAccessManager::class);

    $manager->grant('Blog', $user);
    $manager->revoke('Blog', $user);

    expect($manager->granteeHasGrant('Blog', $user))->toBeFalse();
});
