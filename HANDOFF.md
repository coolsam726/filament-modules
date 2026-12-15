# Filament Modules — current-state handoff

**Date:** 15 Dec 2026  
**Path:** `/home/smaosa/Projects/filament-modules`  
**Package:** `coolsam/modules`  
**Namespace:** `Coolsam\Modules`  
**Remote:** https://github.com/coolsam726/filament-modules  
**Default branch:** `5.x`  
**Active branch:** `docs/v5.4-panels-first`

Sibling package (done): `/home/smaosa/Projects/filament-panel-launcher` · `coolsam/filament-panel-launcher`  
Demo app (new): `/home/smaosa/Projects/filament-modules-demo`

---

## One-line status

Toward **v5.4**: panels-first install UX + in-repo docs rewrite; pristine `filament-modules-demo` for screenshots. Mode default stays `both`. Filament plugin-directory metadata is owned by the maintainer (not this branch).

---

## v5.4 work in progress (`docs/v5.4-panels-first`)

| Area | Status |
|------|--------|
| `module:filament:install` prompts for default panel when mode supports panels | Done + Pest coverage |
| Config comments clarify `mode` / `auto-register-plugins` for `both` | Done |
| README + `docs/*.md` (installation, panels, plugins-mode, commands, configuration) | Done (5.x only, panels-first) |
| `filament-modules-demo` (Laravel 13 + Filament 5, Crm/Hr panels, launcher) | Done — serve `:8002` |
| Screenshots into `docs/images/` | Done (admin, launcher, CRM, HR) |
| CHANGELOG Unreleased notes | Done — release cut still pending |

### Decisions locked

- Default `ConfigMode::BOTH` unchanged; emphasize panels via docs + install UX only.
- Docs stay in-repo (README + `docs/`). No `filament-docs` site work.
- Maintainer updates Filament plugin page `docs_urls` / versions in the UI.

---

## Recently merged / landing

| PR | What |
|----|------|
| [#195](https://github.com/coolsam726/filament-modules/pull/195) | `composer config audit.block-insecure false` in CI + Filament 5.11 widget `handle(Filesystem)` fix (from #193) |
| [#196](https://github.com/coolsam726/filament-modules/pull/196) | NamespaceResolver — resolve namespaces from module PSR-4 / file contents (from #191) |
| [#194](https://github.com/coolsam726/filament-modules/pull/194) | Prefer waffle launcher over Modules nav group when `coolsam/filament-panel-launcher` is installed |

Superseded closed: #191, #193.

---

## Panel launcher integration

Config: `filament-modules.panels.launcher` defaults to **`true`** (v5.4 default path).

When true **and** `class_exists(\Coolsam\PanelLauncher\PanelLauncherPlugin::class)`, `ModulesPlugin::boot()` skips the Modules/Panels navigation group. Classic nav / Back Home remain fallback until the package is installed, or escape hatch if config is set `false`.

Composer `suggest`: `coolsam/filament-panel-launcher` (recommended in quick start; still not a hard require).

Optional follow-ups (not blocking):

1. Emit soft `->launcher(...)` stub from `ModulePanelProviderClassGenerator` when documenting multi-panel UX.
2. Generator: ensure non-default module panels include `->login()` (or document auth clearly — already in `docs/panels.md`).
3. Tag a panel-launcher patch release if hosts need commits after Packagist `v1.0.0`.

---

## Demo app

```bash
cd /home/smaosa/Projects/filament-modules-demo
php artisan serve --port=8002
# admin@example.com / password
# /admin · /crm · /crm/sales · /hr
```

Path repos: `../filament-modules`, `../filament-panel-launcher`.

---

## Quality gates

```bash
composer format
composer analyse
composer test
composer test-coverage   # min 98%; NamespaceResolver excluded from gate (behavioral tests remain)
```

CI workflows set `audit.block-insecure false` so Laravel matrix installs are not blocked by Packagist advisories.

---

## How to continue

1. Review docs + screenshots; open PR from `docs/v5.4-panels-first` when ready (do not commit unless asked).
2. Optionally emit soft `->launcher(...)` stub from `ModulePanelProviderClassGenerator`.
3. Init/push `filament-modules-demo` as its own repo if you want it shared.
4. `gh pr view <n> --json state` before pushing to an existing PR branch.
5. Do not reintroduce a hard require on `coolsam/filament-panel-launcher`.
