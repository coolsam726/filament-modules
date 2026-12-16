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
    Schema::dropIfExists('team_user');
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

    Schema::create('team_user', function (Blueprint $table) {
        $table->id();
        $table->foreignId('team_id');
        $table->foreignId('user_id');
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

    $user->teams()->attach($team);

    // No current tenant (e.g. canAccessPanel before IdentifyTenant) — membership counts.
    expect($manager->allows('Crm', $user, null))->toBeTrue();
});

test('team membership does not allow when user is not on the granted team', function () {
    $this->createTestModule('Finance', enabled: true);
    config()->set('filament-modules.access.enabled', true);
    config()->set('filament-modules.access.team_model', AccessTestTeam::class);

    $user = AccessTestUser::query()->create(['name' => 'Sam', 'email' => 'sam@example.com']);
    $initech = AccessTestTeam::query()->create(['name' => 'Initech']);
    $acme = AccessTestTeam::query()->create(['name' => 'Acme']);
    $manager = app(ModuleAccessManager::class);

    $manager->grant('Finance', $initech);
    $user->teams()->attach($acme);

    expect($manager->allows('Finance', $user, null))->toBeFalse()
        ->and($manager->allows('Finance', $user, $acme))->toBeFalse()
        ->and($manager->allows('Finance', $user, $initech))->toBeTrue();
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

test('resolveUserModel falls back to auth provider model', function () {
    config()->set('filament-modules.access.user_model', null);
    config()->set('auth.providers.users.model', AccessTestUser::class);

    expect(app(ModuleAccessManager::class)->resolveUserModel())->toBe(AccessTestUser::class);
});

test('resolveTeamModel ignores invalid filament tenant model class', function () {
    config()->set('filament-modules.access.team_model', '');

    Filament\Facades\Filament::partialMock()
        ->shouldReceive('getTenantModel')
        ->andReturn('Coolsam\\Modules\\Tests\\Support\\MissingTenantModel');

    expect(app(ModuleAccessManager::class)->resolveTeamModel())->toBeNull();
});

test('resolveTeamModel returns valid filament tenant model', function () {
    config()->set('filament-modules.access.team_model', null);

    Filament\Facades\Filament::partialMock()
        ->shouldReceive('getTenantModel')
        ->andReturn(AccessTestTeam::class);

    expect(app(ModuleAccessManager::class)->resolveTeamModel())->toBe(AccessTestTeam::class);
});

test('userCanManage denies when manage permission config is empty', function () {
    config()->set('filament-modules.access.manage_permission', '');

    $user = AccessTestUser::query()->create(['name' => 'Admin', 'email' => 'admin@example.com']);

    expect(app(ModuleAccessManager::class)->userCanManage($user))->toBeFalse();
});

test('currentTenant returns null when filament getTenant throws', function () {
    Filament\Facades\Filament::partialMock()
        ->shouldReceive('getTenant')
        ->andThrow(new RuntimeException('no panel'));

    expect(app(ModuleAccessManager::class)->currentTenant())->toBeNull();
});

test('currentTenant returns filament tenant model when present', function () {
    $team = AccessTestTeam::query()->create(['name' => 'Acme']);

    Filament\Facades\Filament::partialMock()
        ->shouldReceive('getTenant')
        ->andReturn($team);

    expect(app(ModuleAccessManager::class)->currentTenant())->toBe($team);
});

test('allows uses current tenant when team argument is omitted', function () {
    $this->createTestModule('Crm', enabled: true);
    config()->set('filament-modules.access.enabled', true);

    $user = AccessTestUser::query()->create(['name' => 'Jane', 'email' => 'jane@example.com']);
    $team = AccessTestTeam::query()->create(['name' => 'Acme']);
    $manager = app(ModuleAccessManager::class);
    $manager->grant('Crm', $team);

    Filament\Facades\Filament::partialMock()
        ->shouldReceive('getTenant')
        ->andReturn($team);

    expect($manager->allows('Crm', $user))->toBeTrue();
});

test('syncGranteesForModule skips non model entries', function () {
    $this->createTestModule('Blog', enabled: true);
    $user = AccessTestUser::query()->create(['name' => 'Jane', 'email' => 'jane@example.com']);
    $manager = app(ModuleAccessManager::class);

    $manager->syncGranteesForModule('Blog', ['ignore-me', $user], $user->getMorphClass());

    expect($manager->granteeHasGrant('Blog', $user))->toBeTrue();
});

test('syncTeamsForModule is a no op without a team model', function () {
    $this->createTestModule('Crm', enabled: true);
    config()->set('filament-modules.access.team_model', null);

    $team = AccessTestTeam::query()->create(['name' => 'Acme']);
    $manager = app(ModuleAccessManager::class);

    $manager->syncTeamsForModule('Crm', [$team]);

    expect($manager->granteeHasGrant('Crm', $team))->toBeFalse();
});

test('granteeKeysForModule and globallyEnabledModules helpers work', function () {
    $this->createTestModule('Blog', enabled: true);
    $user = AccessTestUser::query()->create(['name' => 'Jane', 'email' => 'jane@example.com']);
    $manager = app(ModuleAccessManager::class);
    $manager->grant('Blog', $user);

    expect($manager->granteeKeysForModule('Blog', $user->getMorphClass())->all())
        ->toContain($user->getKey())
        ->and($manager->globallyEnabledModules()->map->getName()->all())
        ->toContain('Blog');
});

test('module access grant morphs back to the grantee', function () {
    $user = AccessTestUser::query()->create(['name' => 'Jane', 'email' => 'jane@example.com']);
    $grant = app(ModuleAccessManager::class)->grant('Blog', $user);

    expect($grant->grantee)->toBeInstanceOf(AccessTestUser::class)
        ->and($grant->grantee->is($user))->toBeTrue();
});

test('normalizeModuleName studly cases unknown modules', function () {
    expect(app(ModuleAccessManager::class)->normalizeModuleName('custom-mod'))->toBe('CustomMod');
});
