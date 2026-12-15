# Panels (recommended)

Organize each Laravel module as **one or more Filament panels**. This is the path that pairs cleanly with [`coolsam/filament-panel-launcher`](https://github.com/coolsam726/filament-panel-launcher) (Odoo-style waffle to switch apps).

## Mental model

1. A **host panel** (e.g. Admin) registers `ModulesPlugin`.
2. Each module ships `app/Providers/Filament/*PanelProvider.php` classes.
3. Those providers are auto-discovered and registered for enabled modules.
4. Users switch panels via the waffle launcher (`panels.launcher` defaults to `true`).

![Host admin dashboard](images/admin-dashboard.png)

| CRM analytics | Sales pipeline | HR people analytics |
|---------------|----------------|---------------------|
| ![CRM](images/crm-panel.png) | ![Sales](images/sales-panel.png) | ![HR](images/hr-panel.png) |

| Finance | Fleet | Support |
|---------|-------|---------|
| ![Finance](images/finance-panel.png) | ![Fleet](images/fleet-panel.png) | ![Support](images/support-panel.png) |

| CRM companies | Sales deals | HR employees |
|---------------|-------------|--------------|
| ![Companies](images/crm-companies.png) | ![Deals](images/sales-deals.png) | ![Employees](images/hr-employees.png) |

```
Host Admin Panel
  └── ModulesPlugin
        ├── Crm → crm-app, crm-sales
        └── Hr  → hr-app
```

## Create a panel

```bash
php artisan module:make:filament-panel
# aliases: module:filament:panel, module:filament:make-panel
```

Or during install (when mode supports panels):

```bash
php artisan module:filament:install Crm
# → “Would you like to create a default Filament panel for this module?”
```

Generated layout (simplified):

```
Modules/Crm/
  app/
    Filament/
      CrmApp/           # panel component directory (Resources, Pages, Widgets, Clusters)
    Providers/
      Filament/
        CrmPanelProvider.php
```

Panel IDs are namespaced as `{moduleKebab}-{panelId}` (e.g. module `Crm` + id `app` → `crm-app`) so they stay unique across modules.

## Scoping resources to a panel

Resources, pages, widgets, and clusters belong to a panel through that panel’s `PanelProvider` — typically `discoverResources()`, `discoverPages()`, `discoverWidgets()`, and `discoverClusters()` pointing at the panel’s Filament subdirectory.

To keep a resource in a single panel:

1. Generate it into the target module (and panel folder when prompted).
2. Ensure only that panel’s provider discovers that directory/namespace.
3. Keep `ModulesPlugin` on the host panel so navigation / launcher can reach the module panel.

## Auth & login

Module panels are not the default panel. Give each panel a login (or share auth carefully), e.g.:

```php
return $panel
    ->id('crm-app')
    ->path('crm')
    ->login()
    // ...
```

Without `->login()` (or another configured auth entry URL), unauthenticated visits may throw `Route [login] not defined`.

## Panel launcher (default UX)

`coolsam/modules` requires [`coolsam/filament-panel-launcher`](https://github.com/coolsam726/filament-panel-launcher). With `filament-modules.panels.launcher` defaulting to **`true`**, the waffle owns panel switching and `ModulesPlugin` **skips** the classic Panels navigation group.

![Waffle launcher with module panels](images/launcher-open.png)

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

### Escape hatch / fallback

Set `panels.launcher` to `false` only if you must keep the classic host **Panels** nav group and **Back Home** chrome instead of the waffle.

## Multi-panel modules

A module may register several panels (e.g. CRM + Sales under `Modules/Crm`). Each gets its own provider, path, discovery directories, and launcher tile. See the sibling demo app `filament-modules-demo` for a working example.
