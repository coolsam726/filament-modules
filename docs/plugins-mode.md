# Plugins mode (alternate)

Besides panels, a module can expose a Filament **plugin** that mounts resources, pages, and widgets into the **host** panel. Use this when you want module UI inside Admin rather than as a separate app panel.

## When to use it

- Mode is `plugins` or `both` (default is `both`).
- `auto-register-plugins` is `true` (default), or you register plugins manually.

Panels remain independently discoverable; plugins mode only controls host-panel plugin auto-registration and (with panels) nav behaviour.

## Create a plugin

```bash
php artisan module:make:filament-plugin
# aliases: module:filament:plugin, module:filament:make-plugin
```

`module:filament:install` also creates a default `{Module}Plugin` when mode supports plugins.

The plugin class uses the `ModuleFilamentPlugin` trait to discover Filament components under the module.

## Manual registration

If `auto-register-plugins` is `false`:

```php
use Modules\Crm\Filament\CrmPlugin;

->plugin(CrmPlugin::make())
```

## Clusters

With `clusters.enabled`, install can create a default cluster so module Filament files live under `Filament/Clusters/{Name}`. Clusters are especially useful in plugins mode so each module gets a clear group inside the host panel. `clusters.use-top-navigation` moves cluster navigation to the top bar when enabled.

## Panels vs plugins

| Goal | Prefer |
|------|--------|
| Separate “app” per module + waffle switcher | [Panels](panels.md) |
| Everything inside one Admin panel | Plugins (this page) |
| Both (default config) | `mode = both` — panels for apps, plugins for host-mounted extras |
