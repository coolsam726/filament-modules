# Configuration

Published file: `config/filament-modules.php`.

## `mode`

String enum via `Coolsam\Modules\Enums\ConfigMode`:

| Value | Host plugins auto-register | Panels nav / install panel prompt |
|-------|----------------------------|-----------------------------------|
| `panels` | No | Yes |
| `plugins` | Yes (if `auto-register-plugins`) | No |
| `both` (default) | Yes (if `auto-register-plugins`) | Yes |

Module `PanelProvider` classes are still discovered when present; `mode` gates plugin auto-registration and panel navigation / install UX, not discovery of providers.

## `auto-register-plugins`

When `true` and mode is `plugins` or `both`, `ModulesPlugin` attaches each module’s `*Plugin.php` to the host panel.

## `clusters`

- `enabled` — install may scaffold a default cluster and prefer cluster directories.
- `use-top-navigation` — use top navigation between clusters with side sub-navigation.

## `panels`

- `group` — navigation group label (classic nav; ignored when launcher defers).
- `group-icon` — Heroicon / icon for that group.
- `group-sort` — sort order for the group.
- `open-in-new-tab` — open module panel links in a new tab.
- `launcher` — **`true` by default** (v5.4+). When the launcher package is installed, skip the classic Panels nav group so the waffle owns switching. Set `false` only as an escape hatch to keep host Panels links.

## `access`

Opt-in soft allowlist. Default `enabled` is `false` (no behavior change). See [Module access](module-access.md).

| Key | Purpose |
|-----|---------|
| `enabled` | Turn on per-actor grants |
| `user_model` | Override user model (default auth provider) |
| `team_model` | Override Filament tenant model; `null` = discover or users-only |
| `panel_ids` | Limit `ManageModuleAccess` registration to these host panel ids |
| `bypass_permission` | Gate ability to skip allowlist when using modules |
| `manage_permission` | Gate ability to open Module access UI (default `manage-module-access`) |
| `navigation_group` / `navigation_sort` | Host nav placement for Module access |
