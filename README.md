# Filament Modules (5.x)

[![Latest Version on Packagist](https://img.shields.io/packagist/v/coolsam/modules.svg?style=for-the-badge)](https://packagist.org/packages/coolsam/modules)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/coolsam726/filament-modules/run-tests.yml?branch=5.x&label=tests&style=for-the-badge)](https://github.com/coolsam726/filament-modules/actions?query=workflow%3Arun-tests+branch%3A5.x)
[![Codecov](https://img.shields.io/codecov/c/github/coolsam726/filament-modules/5.x?style=for-the-badge&logo=codecov)](https://app.codecov.io/gh/coolsam726/filament-modules/tree/5.x)
[![Total Downloads](https://img.shields.io/packagist/dt/coolsam/modules.svg?style=for-the-badge)](https://packagist.org/packages/coolsam/modules)

> **5.x** — Laravel 11 / 12 / 13, Filament 4.x / 5.x, `nwidart/laravel-modules` 11+.  
> Older majors: [4.x](https://github.com/coolsam726/filament-modules/tree/4.x) · [3.x](https://github.com/coolsam726/filament-modules/tree/3.x)

![Filament Modules](docs/images/filament-2560x1440.jpg)

Organize Filament into autonomous [nwidart/laravel-modules](https://docs.laravelmodules.com) modules. The recommended layout is **one or more Filament panels per module**, switched with [`coolsam/filament-panel-launcher`](https://github.com/coolsam726/filament-panel-launcher). You can also mount a module as a Filament plugin inside the host panel. Opt-in **module access** grants modules per user or Filament tenant.

| Admin | CRM | Sales | Launcher |
|-------|-----|-------|----------|
| ![Admin](docs/images/admin-dashboard.png) | ![CRM](docs/images/crm-panel.png) | ![Sales](docs/images/sales-panel.png) | ![Launcher](docs/images/launcher-open.png) |

| HR | Finance | Fleet | Support |
|----|---------|-------|---------|
| ![HR](docs/images/hr-panel.png) | ![Finance](docs/images/finance-panel.png) | ![Fleet](docs/images/fleet-panel.png) | ![Support](docs/images/support-panel.png) |

| Companies | Deals | Employees |
|-----------|-------|-----------|
| ![Companies](docs/images/crm-companies.png) | ![Deals](docs/images/sales-deals.png) | ![Employees](docs/images/hr-employees.png) |

## Contents

- [Version matrix](#version-matrix)
- [Installation](#installation)
- [Panels](#panels-recommended)
- [Plugins mode](#plugins-mode-alternate)
- [Module access](#module-access-per-user--per-team)
- [Commands](#commands)
- [Configuration](#configuration)
- [Testing](#testing)
- [Security](#security)
- [Changelog](#changelog) · [Contributing](#contributing) · [License](#license)

## Version matrix

| Package | Laravel | Filament | nwidart/laravel-modules |
|---------|---------|----------|-------------------------|
| **5.x** | 11.x, 12.x, 13.x | 4.x, 5.x | 11.x, 12.x, 13.x |
| 4.x | 11.x, 12.x | 3.x | 11.x, 12.x |
| 3.x | 10.x | 3.x | 11.x |

---

## Installation

### 1. Require the package

```bash
composer require coolsam/modules
```

Composer pulls a compatible `nwidart/laravel-modules` release. Configure Laravel Modules **before** continuing — see the [laravel-modules docs](https://laravelmodules.com/docs/v13).

### 2. Autoload modules (merge-plugin)

In your application `composer.json`:

```json
"extra": {
    "laravel": {
        "dont-discover": []
    },
    "merge-plugin": {
        "include": [
            "Modules/*/composer.json"
        ]
    }
}
```

```bash
composer config allow-plugins.wikimedia/composer-merge-plugin true
composer require wikimedia/composer-merge-plugin
composer dump-autoload
```

### 3. Publish & install

```bash
php artisan modules:install
```

Or publish only this package’s config:

```bash
php artisan vendor:publish --tag="modules-config"
```

Config: `config/filament-modules.php` (see [Configuration](#configuration)).

### 4. Register `ModulesPlugin` on the host panel

```php
use Coolsam\Modules\ModulesPlugin;
use Filament\Panel;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugin(ModulesPlugin::make());
}
```

With default mode (`both`), this:

- Auto-registers module Filament plugins into the host panel (when `auto-register-plugins` is true)
- Discovers module `PanelProvider`s (always, via the service provider)
- Uses [`coolsam/filament-panel-launcher`](https://github.com/coolsam726/filament-panel-launcher) so the waffle owns panel switching when `panels.launcher` is `true`

### 5. Add Filament to a module (panels-first)

```bash
php artisan module:make Crm
php artisan module:filament:install Crm
```

When mode supports panels (`panels` or `both`), you are asked to create a **default Filament panel** first. When mode supports plugins, a default `*Plugin` class is also created. Clusters remain optional.

---

## Panels (recommended)

Each Laravel module is **one or more Filament panels**, switched with the waffle launcher.

### Mental model

1. A **host panel** (e.g. Admin) registers `ModulesPlugin`.
2. Each module ships `app/Providers/Filament/*PanelProvider.php`.
3. Those providers are auto-discovered for enabled modules.
4. Users switch panels via the waffle (`panels.launcher` defaults to `true`).

```
Host Admin Panel
  └── ModulesPlugin
        ├── Crm → crm-app, crm-sales
        └── Hr  → hr-app
```

### Create a panel

```bash
php artisan module:make:filament-panel
# aliases: module:filament:panel, module:filament:make-panel
```

Or during install:

```bash
php artisan module:filament:install Crm
# → “Would you like to create a default Filament panel for this module?”
```

Generated layout (simplified):

```
Modules/Crm/
  app/
    Filament/
      CrmApp/                 # Resources, Pages, Widgets, Clusters
    Providers/
      Filament/
        CrmPanelProvider.php
```

Panel IDs are `{moduleKebab}-{panelId}` (e.g. `Crm` + `app` → `crm-app`).

### Scoping resources to a panel

Resources, pages, widgets, and clusters belong to a panel through that panel’s `PanelProvider` — typically `discoverResources()`, `discoverPages()`, `discoverWidgets()`, and `discoverClusters()` on the panel’s Filament subdirectory.

1. Generate into the target module (and panel folder when prompted).
2. Ensure only that panel’s provider discovers that directory/namespace.
3. Keep `ModulesPlugin` on the host so the launcher can reach the module panel.

### Auth & login

Module panels are not the default panel. Give each a login (or share auth carefully):

```php
return $panel
    ->id('crm-app')
    ->path('crm')
    ->login()
    // ...
```

Without `->login()` (or another auth entry URL), unauthenticated visits may throw `Route [login] not defined`.

### Panel launcher (default UX)

`coolsam/modules` requires [`coolsam/filament-panel-launcher`](https://github.com/coolsam726/filament-panel-launcher). With `panels.launcher` defaulting to **`true`**, the waffle owns switching and `ModulesPlugin` **skips** the classic Panels navigation group.

![Waffle launcher](docs/images/launcher-open.png)

Annotate each panel’s tile:

```php
use Coolsam\PanelLauncher\PanelLauncherOptions;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;

->launcher(fn (PanelLauncherOptions $launcher) => $launcher
    ->icon(Heroicon::OutlinedBriefcase)
    ->accent(Color::Sky)
    ->sort(20)
)
```

**Escape hatch:** set `panels.launcher` to `false` only if you must keep the classic host **Panels** nav group and **Back Home** chrome.

### Multi-panel modules

A module may register several panels (e.g. CRM + Sales under `Modules/Crm`). Each gets its own provider, path, discovery directories, and launcher tile.

---

## Plugins mode (alternate)

A module can expose a Filament **plugin** that mounts resources, pages, and widgets into the **host** panel — useful when you want module UI inside Admin rather than as a separate app.

### When to use it

- Mode is `plugins` or `both` (default `both`).
- `auto-register-plugins` is `true` (default), or you register plugins manually.

| Goal | Prefer |
|------|--------|
| Separate “app” per module + waffle | [Panels](#panels-recommended) |
| Everything inside one Admin panel | Plugins |
| Both | `mode = both` |

### Create a plugin

```bash
php artisan module:make:filament-plugin
# aliases: module:filament:plugin, module:filament:make-plugin
```

`module:filament:install` also creates a default `{Module}Plugin` when mode supports plugins. The class uses the `ModuleFilamentPlugin` trait to discover Filament components under the module.

### Manual registration

If `auto-register-plugins` is `false`:

```php
use Modules\Crm\Filament\CrmPlugin;

->plugin(CrmPlugin::make())
```

### Clusters

With `clusters.enabled`, install can create a default cluster under `Filament/Clusters/{Name}`. Especially useful in plugins mode so each module gets a clear group in the host panel. `clusters.use-top-navigation` moves cluster navigation to the top bar when enabled.

---

## Module access (per user / per team)

Opt-in **soft** allowlist: modules stay globally enabled in nwidart (providers still boot), but only granted users — or members of a granted Filament **tenant** — see them in the launcher, nav, and `canAccess` checks.

> UI copy says **Access**. Use `php artisan module:enable|disable` for global install. Do not confuse the two.

| By module | By team | User exceptions |
|-----------|---------|-----------------|
| ![By module](docs/images/module-access-by-module.png) | ![By team](docs/images/module-access-by-team.png) | ![User exceptions](docs/images/module-access-by-user.png) |

### Enable

```bash
php artisan vendor:publish --tag="modules-migrations"
php artisan migrate
```

```php
// config/filament-modules.php
'access' => [
    'enabled' => true,
    'manage_permission' => 'manage-module-access',
    // 'bypass_permission' => 'bypass-module-access',
    // 'team_model' => null, // Filament::getTenantModel() when tenancy is set
    // 'panel_ids' => ['admin'],
],
```

Default `enabled` is `false` (BC).

Define who may open the admin UI:

```php
use App\Models\User;
use Illuminate\Support\Facades\Gate;

Gate::define('manage-module-access', fn (User $user) => $user->is_admin);
```

With `ModulesPlugin` on the host and `access.enabled = true`, **Module access** appears in host nav (e.g. `/admin/module-access`). Only users who pass `manage_permission` can see it.

### Panel launcher integration

```php
use Coolsam\Modules\Traits\ChecksModulePanelAccess;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements FilamentUser
{
    use ChecksModulePanelAccess;
}
```

`canAccessPanel()` maps the panel path’s first segment to a module and calls `ModuleAccessManager::allows()`. Host panels stay allowed. Package base `Page` / `Resource` / widgets already use `CanAccessTrait`.

### How access is decided

1. Module must be globally `isEnabled()`.
2. If `access.enabled` is `false` → all enabled modules available.
3. If `true` → allow when **any** of: user grant, current Filament tenant grant (`Filament::getTenant()`), **any team the user belongs to** that has a grant (used when there is no current tenant yet — e.g. `canAccessPanel`), or `bypass_permission`.
4. Deny does **not** unload providers.

**Teams = Filament tenancy** (optional): `access.team_model` or `filament()->getTenantModel()`.

| App shape | Admin UI | Runtime |
|-----------|----------|---------|
| Tenant model set | By module → teams, By team, User exceptions | user, current tenant, or membership in a granted team |
| No tenancy | By module → users (bulk), By user | user grant only (+ bypass) |

For multi-panel apps, pair with [`coolsam/filament-global-tenancy`](https://github.com/coolsam726/filament-global-tenancy) so every panel shares the same tenant model (optional `PanelProvider` excludes) instead of calling `->tenant()` on each provider.

Seed grants (or bypass for admins) **before** flipping `enabled` to `true`, or the launcher will look empty.

```php
use Coolsam\Modules\Access\ModuleAccessManager;

$access = app(ModuleAccessManager::class);

$access->grant('Crm', $user);
$access->syncForGrantee($team, ['Crm', 'Hr', 'Finance']);
$access->syncUsersForModule('Crm', [$userA, $userB]);
$access->syncTeamsForModule('Crm', [$teamA, $teamB]); // no-op without tenant model
$access->allows('Crm', $user, $team);
$access->modulesFor($user, $team);
```

### API cheat sheet

```php
$access = app(\Coolsam\Modules\Access\ModuleAccessManager::class);

$access->isEnabled();
$access->hasTeamModel();
$access->allows('Crm', $user, $team);
$access->grant('Crm', $user);
$access->revoke('Crm', $user);
$access->syncForGrantee($grantee, ['Crm', 'Hr']);
$access->syncUsersForModule('Crm', [$userA, $userB]);
$access->syncTeamsForModule('Crm', [$teamA, $teamB]);
$access->modulesFor($user, $team);
$access->userCanManage($user);
$access->userBypasses($user);
```

---

## Commands

All generators are interactive. Pass `module` (and panel when relevant) to skip prompts.

```bash
# Install Filament into a module (panels-first when mode supports panels)
php artisan module:filament:install {Module}

# Panels
php artisan module:make:filament-panel
# aliases: module:filament:panel | module:filament:make-panel

# Plugins
php artisan module:make:filament-plugin
# module:filament:plugin | module:filament:make-plugin

# Resources / pages / widgets / clusters
php artisan module:make:filament-resource
php artisan module:make:filament-page
php artisan module:make:filament-widget
php artisan module:make:filament-cluster
# (same pattern: module:filament:* aliases)

# Theme (WIP)
php artisan module:make:filament-theme
```

When mode supports panels, resource/page/widget generators can target a module panel directory.

---

## Configuration

Published file: `config/filament-modules.php`.

### `mode`

`Coolsam\Modules\Enums\ConfigMode`:

| Value | Host plugins auto-register | Panels nav / install panel prompt |
|-------|----------------------------|-----------------------------------|
| `panels` | No | Yes |
| `plugins` | Yes (if `auto-register-plugins`) | No |
| `both` (default) | Yes (if `auto-register-plugins`) | Yes |

Module `PanelProvider` classes are still discovered when present; `mode` gates plugin auto-registration and panel navigation / install UX, not provider discovery.

### `auto-register-plugins`

When `true` and mode is `plugins` or `both`, `ModulesPlugin` attaches each module’s `*Plugin.php` to the host panel.

### `clusters`

- `enabled` — install may scaffold a default cluster and prefer cluster directories.
- `use-top-navigation` — top navigation between clusters with side sub-navigation.

### `panels`

- `group` — classic Panels nav group label (ignored when launcher defers).
- `group-icon` / `group-sort` / `open-in-new-tab`
- `launcher` — **`true` by default**. Prefer waffle over classic Panels nav. Set `false` only as escape hatch.

### `access`

Opt-in soft allowlist. Default `enabled` is `false`.

| Key | Purpose |
|-----|---------|
| `enabled` | Turn on per-actor grants |
| `user_model` | Override user model (default auth provider) |
| `team_model` | Override Filament tenant model; `null` = discover or users-only |
| `panel_ids` | Limit `ManageModuleAccess` to these host panel ids |
| `bypass_permission` | Gate ability to skip allowlist when using modules |
| `manage_permission` | Gate ability to open Module access UI (default `manage-module-access`) |
| `navigation_group` / `navigation_sort` | Host nav placement for Module access |

---

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md).

## Contributing

Please see [CONTRIBUTING](.github/CONTRIBUTING.md).

## Security

If you discover a security vulnerability, **do not** open a public GitHub issue. Email **maosa.sam@gmail.com** instead so it can be addressed privately.

Please include:

- A clear description of the issue and impact
- Steps to reproduce (PoC if possible)
- Affected package version / branch (e.g. `5.x`)
- Any suggested fix, if you have one

You should receive an acknowledgement when the report is received. Please allow reasonable time for a fix and coordinated disclosure before posting publicly.

### Soft module access

[Module access](#module-access-per-user--per-team) is an **authorization / UI allowlist**, not a hard isolation boundary. Globally enabled nwidart modules still boot (providers, routes, migrations). Do not treat grants as a substitute for disabling a module, network controls, or application-level authorization on sensitive actions.

## Credits

- [Sam Maosa](https://github.com/coolsam726)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
