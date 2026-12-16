# Soft module access (per user / per team)

Opt-in allowlist so **globally enabled** nwidart modules can be granted to users and (optionally) Filament tenants. Providers and routes still boot; this layer **hides and authorizes** entry points.

> UI copy always says **Access**. Use `php artisan module:enable|disable` for global install — never confuse the two.

## Enable

1. Publish and run the migration:

```bash
php artisan vendor:publish --tag="modules-migrations"
php artisan migrate
```

2. In `config/filament-modules.php`:

```php
'access' => [
    'enabled' => true,
    'manage_permission' => 'manage-module-access',
    // 'bypass_permission' => 'bypass-module-access',
    // 'team_model' => null, // defaults to Filament::getTenantModel() when tenancy is set
    // 'panel_ids' => ['admin'],
],
```

3. Define the manage Gate (or Spatie permission with the same name):

```php
Gate::define('manage-module-access', fn (User $user) => $user->is_admin);
```

4. Keep `ModulesPlugin` on the **host** panel. When `access.enabled` is true it registers **Module access** at `/admin/module-access` (slug `module-access`).

## Resolution

1. Module must be globally `isEnabled()`.
2. If `access.enabled` is `false` (default) → all enabled modules remain available (BC).
3. If `true` → allow when any of:
   - User has a grant for that module, or
   - Current Filament tenant (`Filament::getTenant()`) has a grant, or
   - User passes `bypass_permission`
4. Deny does **not** unload module providers.

**Teams = Filament tenancy.** Detect via `access.team_model` or `filament()->getTenantModel()`. No tenant model → users-only UI and runtime (user grants + bypass only).

## Admin UI

| App shape | Primary UI |
|-----------|------------|
| Tenant model set | **By module → teams**, By team, User exceptions |
| No tenancy | **By module → users** (bulk), By user |

Open **Module access** on the host panel. Only users who pass `manage_permission` can see or use it.

## Panel launcher

On your User model:

```php
use Coolsam\Modules\Traits\ChecksModulePanelAccess;

class User extends Authenticatable
{
    use ChecksModulePanelAccess;
}
```

`canAccessPanel()` maps the panel path’s first segment to a module and calls `ModuleAccessManager::allows()`. Host panels (no module) stay allowed.

Resources/pages/widgets that extend the package base classes already use `CanAccessTrait`, which consults the same manager after the global enable check.

## API

```php
use Coolsam\Modules\Access\ModuleAccessManager;

$access = app(ModuleAccessManager::class);

$access->allows('Crm', $user, $team);
$access->grant('Crm', $user);
$access->revoke('Crm', $user);
$access->syncForGrantee($team, ['Crm', 'Hr']);
$access->syncTeamsForModule('Crm', [$teamA, $teamB]);
$access->syncUsersForModule('Crm', [$userA, $userB]);
$access->modulesFor($user, $team);
```

## Turning access on safely

When you flip `enabled` to `true`, users without grants see an empty launcher. Seed grants first (or use **Grant all** / bypass for admins), then enable.
