# Filament Modules (5.x)

[![Latest Version on Packagist](https://img.shields.io/packagist/v/coolsam/modules.svg?style=for-the-badge)](https://packagist.org/packages/coolsam/modules)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/coolsam726/filament-modules/run-tests.yml?branch=5.x&label=tests&style=for-the-badge)](https://github.com/coolsam726/filament-modules/actions?query=workflow%3Arun-tests+branch%3A5.x)
[![Codecov](https://img.shields.io/codecov/c/github/coolsam726/filament-modules/5.x?style=for-the-badge&logo=codecov)](https://app.codecov.io/gh/coolsam726/filament-modules/tree/5.x)
[![Total Downloads](https://img.shields.io/packagist/dt/coolsam/modules.svg?style=for-the-badge)](https://packagist.org/packages/coolsam/modules)

> **5.x documentation** — Laravel 11 / 12 / 13, Filament 4.x / 5.x, `nwidart/laravel-modules` 11+.  
> Older majors: [4.x docs](https://github.com/coolsam726/filament-modules/tree/4.x) · [3.x docs](https://github.com/coolsam726/filament-modules/tree/3.x)

![Filament Modules](docs/images/filament-2560x1440.jpg)

Organize Filament into autonomous [nwidart/laravel-modules](https://docs.laravelmodules.com) modules. The recommended layout is **one or more Filament panels per module**, switched with [`coolsam/filament-panel-launcher`](https://github.com/coolsam726/filament-panel-launcher). You can also mount a module as a Filament plugin inside the host panel when that fits better.

| Admin + launcher | CRM | Sales |
|------------------|-----|-------|
| ![Admin dashboard](docs/images/admin-dashboard.png) | ![CRM companies](docs/images/crm-companies.png) | ![Sales deals](docs/images/sales-deals.png) |

| HR | Finance | Fleet |
|----|---------|-------|
| ![HR employees](docs/images/hr-employees.png) | ![Finance panel](docs/images/finance-panel.png) | ![Fleet panel](docs/images/fleet-panel.png) |

| Support | Apps launcher |
|---------|---------------|
| ![Support panel](docs/images/support-panel.png) | ![Panel launcher open](docs/images/launcher-open.png) |

## Version matrix

| Package | Laravel | Filament | nwidart/laravel-modules |
|---------|---------|----------|-------------------------|
| **5.x** | 11.x, 12.x, 13.x | 4.x, 5.x | 11.x, 12.x, 13.x |
| 4.x | 11.x, 12.x | 3.x | 11.x, 12.x |
| 3.x | 10.x | 3.x | 11.x |

## Quick start

```bash
composer require coolsam/modules
```

1. Configure Laravel Modules + Composer merge-plugin ([Installation](docs/installation.md)).
2. Publish config: `php artisan vendor:publish --tag="modules-config"`.
3. Register the plugin on your host panel:

```php
use Coolsam\Modules\ModulesPlugin;

->plugin(ModulesPlugin::make())
```

`coolsam/modules` already pulls [`coolsam/filament-panel-launcher`](https://github.com/coolsam726/filament-panel-launcher). With `panels.launcher` defaulting to `true`, the waffle owns panel switching out of the box.

4. Scaffold a module with a default panel:

```bash
php artisan module:make Crm
php artisan module:filament:install Crm
```

Default `mode` remains `both` (plugins + panels). Docs and install UX lead with **panels** + launcher.

## Documentation

| Guide | Topic |
|-------|--------|
| [Installation](docs/installation.md) | nwidart setup, merge-plugin, `ModulesPlugin` |
| [Panels](docs/panels.md) | Multi-panel modules, scoping, launcher vs nav group |
| [Plugins mode](docs/plugins-mode.md) | Mounting module UI into the host panel |
| [Commands](docs/commands.md) | Generators for panels, plugins, resources, pages, widgets, clusters |
| [Configuration](docs/configuration.md) | `config/filament-modules.php` reference |
| [Module access](docs/module-access.md) | Opt-in per-user / per-tenant soft ACL |

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md).

## Contributing

Please see [CONTRIBUTING](.github/CONTRIBUTING.md).

## Security

Please review [our security policy](../../security/policy).

## Credits

- [Sam Maosa](https://github.com/coolsam726)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
