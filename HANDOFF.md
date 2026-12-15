# Filament Modules — current-state handoff

**Date:** 15 Dec 2026  
**Path:** `/home/smaosa/Projects/filament-modules`  
**Package:** `coolsam/modules`  
**Namespace:** `Coolsam\Modules`  
**Remote:** https://github.com/coolsam726/filament-modules  
**Default branch:** `5.x`  

Sibling package (done): `/home/smaosa/Projects/filament-panel-launcher` · `coolsam/filament-panel-launcher`

---

## One-line status

`5.x` is cleaned up: Composer advisory CI fix + Filament 5.11 widget command (#195), NamespaceResolver (#196), and panel-launcher nav deferral (#194) are landed or landing. Continue from `5.x` for new work.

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

Config: `filament-modules.panels.launcher` (default `true`).

When true **and** `class_exists(\Coolsam\PanelLauncher\PanelLauncherPlugin::class)`, `ModulesPlugin::boot()` skips the Modules/Panels navigation group.

Composer `suggest`: `coolsam/filament-panel-launcher`.

Optional follow-ups (not blocking):

1. Emit soft `->launcher(...)` stub from `ModulePanelProviderClassGenerator` when documenting multi-panel UX.
2. Tag a panel-launcher patch release if hosts need commits after Packagist `v1.0.0`.
3. README multi-panel waffle section polish.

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

1. Open this repo as the workspace.
2. Read this file; prefer `5.x` as base for new branches.
3. `gh pr view <n> --json state` before pushing to an existing PR branch.
4. Do not reintroduce a hard require on `coolsam/filament-panel-launcher`.
