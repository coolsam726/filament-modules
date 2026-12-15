# Installation

This guide is for **filament-modules 5.x** (Laravel 11–13, Filament 4.x / 5.x, `nwidart/laravel-modules` 11+).

## 1. Require the package

```bash
composer require coolsam/modules
```

Composer pulls a compatible `nwidart/laravel-modules` release (`^11` / `^12` / `^13` matching your Laravel major). Configure Laravel Modules **before** continuing — see the [laravel-modules docs](https://laravelmodules.com/docs/v13).

## 2. Autoload modules (merge-plugin)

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

Allow the plugin if Composer asks:

```bash
composer config allow-plugins.wikimedia/composer-merge-plugin true
composer require wikimedia/composer-merge-plugin
composer dump-autoload
```

## 3. Publish & install

```bash
php artisan modules:install
```

Or publish only this package’s config:

```bash
php artisan vendor:publish --tag="modules-config"
```

Config lives at `config/filament-modules.php`. See [Configuration](configuration.md).

## 4. Register `ModulesPlugin` on the host panel

```php
use Coolsam\Modules\ModulesPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugin(ModulesPlugin::make());
}
```

With the default mode (`both`), this:

- Auto-registers module Filament plugins into the host panel (when `auto-register-plugins` is true)
- Discovers module `PanelProvider`s (always, via the service provider)
- With `panels.launcher` defaulting to `true`, installs [`coolsam/filament-panel-launcher`](https://github.com/coolsam726/filament-panel-launcher) so the waffle owns panel switching (classic Panels nav group is skipped)

```bash
composer require coolsam/filament-panel-launcher
```

## 5. Add Filament to a module (panels-first)

```bash
php artisan module:make Crm
php artisan module:filament:install Crm
```

When mode supports panels (`panels` or `both`), you are asked to create a **default Filament panel** for the module first. When mode supports plugins, a default `*Plugin` class is also created. Clusters remain optional.

Recommended next step: [Panels](panels.md).
