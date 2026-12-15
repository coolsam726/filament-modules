# Commands

All generators are interactive. Pass `module` (and panel when relevant) to skip prompts.

## Install Filament into a module

```bash
php artisan module:filament:install {Module}
```

Panels-first when mode supports panels: prompts for a default panel, then plugin (if mode supports plugins), then optional cluster.

## Panels

```bash
php artisan module:make:filament-panel
# module:filament:panel | module:filament:make-panel
```

## Plugins

```bash
php artisan module:make:filament-plugin
# module:filament:plugin | module:filament:make-plugin
```

## Resources

```bash
php artisan module:make:filament-resource
# module:filament:resource | module:filament:make-resource
```

When mode supports panels, you can target a module panel directory.

## Pages

```bash
php artisan module:make:filament-page
# module:filament:page | module:filament:make-page
```

## Widgets

```bash
php artisan module:make:filament-widget
# module:filament:widget | module:filament:make-widget
```

## Clusters

```bash
php artisan module:make:filament-cluster
# module:filament:cluster | module:filament:make-cluster
```

## Theme (WIP)

```bash
php artisan module:make:filament-theme
# module:filament:theme | module:filament:make-theme
```
