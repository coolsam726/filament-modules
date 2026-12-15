# Filament Modules — current-state handoff

**Date:** 15 Dec 2026  
**Path:** `/home/smaosa/Projects/filament-modules`  
**Package:** `coolsam/modules`  
**Namespace:** `Coolsam\Modules`  
**Remote:** https://github.com/coolsam726/filament-modules  
**Default branch:** `5.x`  
**Active branch:** `feature/panel-launcher-integration`  
**Open PR:** https://github.com/coolsam726/filament-modules/pull/194  

Sibling package (done): `/home/smaosa/Projects/filament-panel-launcher` · `coolsam/filament-panel-launcher` · https://github.com/coolsam726/filament-panel-launcher  

Do not rebuild either package from scratch. Prefer continuing from these trees (`php`, `composer`, `gh`, `git` on the host).

---

## One-line status

`filament-panel-launcher` is feature-complete and merged to `main` (incl. all Filament locales + primary-accent default). `filament-modules` already has a thin integration on **PR #194** (prefer waffle over Modules nav group when the launcher is installed). Next work lives here: finish/land that PR (CI is red for Composer security advisories, not the feature), then optionally emit `->launcher()` from the module panel generator and tighten docs/tests.

---

## Sibling: panel launcher (done — do not reopen unless bugs)

| Item | Value |
|------|--------|
| Path | `/home/smaosa/Projects/filament-panel-launcher` |
| Composer | `coolsam/filament-panel-launcher` |
| Packagist | published (`v1.0.0`; `main` is ahead — tag a patch if hosts need post-v1.0.0 commits) |
| Latest merge | [#5](https://github.com/coolsam726/filament-panel-launcher/pull/5) translations (65 Filament locales) + default accent = panel `primary` / Filament default primary |
| API | Per-panel `->launcher(fn (PanelLauncherOptions $o) => $o->icon()->accent()->label()->sort()->hidden())` |
| Accent resolve | launcher accent → global accents map → panel `colors.primary` → `ColorManager::DEFAULT_COLORS['primary']` |
| Auto-register | On by default; waffle on `TOPBAR_START` |

Quality: Pint / PHPStan / PHPUnit / 100% `src/` coverage on PHP 8.2–8.5. Local rule: check PR is still **OPEN** before pushing (`filament-panel-launcher/.cursor/rules/check-pr-before-push.mdc`).

---

## This package: packaging & identity

| Item | Value |
|------|--------|
| Composer name | `coolsam/modules` |
| PSR-4 | `Coolsam\Modules\` → `src/` |
| Provider | `Coolsam\Modules\ModulesServiceProvider` |
| Plugin id | `modules` |
| Suggest | `coolsam/filament-panel-launcher` (optional) |
| Filament | `^4.0\|^5.0` |
| PHP | `^8.3` |
| Laravel Modules | `nwidart/laravel-modules` `^11\|^12\|^13` |
| License | MIT |

---

## Panel-launcher integration (in progress)

### Already on `feature/panel-launcher-integration` (PR #194)

Commit `1a41d1b` — Prefer panel launcher over Modules nav group when installed.

| File | Change |
|------|--------|
| `config/filament-modules.php` | `panels.launcher` => `true` |
| `src/ModulesPlugin.php` | `boot()` early-returns when `shouldDeferPanelLinksToLauncher()` |
| `composer.json` | `suggest.coolsam/filament-panel-launcher` |
| `README.md` | Documents `panels.launcher` |
| `tests/Unit/ModulesPluginTest.php` | Forces `panels.launcher => false` where classic nav is asserted |

Detection logic (soft — no hard require):

```php
config('filament-modules.panels.launcher', true)
&& class_exists(\Coolsam\PanelLauncher\PanelLauncherPlugin::class)
```

### CI on #194

All matrix jobs failed at **Composer resolve** because Packagist now blocks Laravel versions hit by security advisories (`policy.advisories.block`). This is environmental / workflow config, not a regression in the launcher commit. Fix before merge (options): bump matrix to patched Laravel minors, set Composer advisory policy in CI (`COMPOSER_AUDIT` / `config.audit` / ignore for test installs as other Coolsam packages do), or align with how `5.x` CI currently succeeds on the default branch.

### Gaps still to do (priority order)

1. **Unblock CI / land #194** — advisory policy or Laravel constraint bump; re-run checks; merge into `5.x`.
2. **Test the deferral path** — add a unit test that stubs/fakes `class_exists(PanelLauncherPlugin::class)` (or requires the package in require-dev) and asserts `boot()` does **not** add the Modules/Panels nav group when `panels.launcher` is true.
3. **Panel generator stub** — in `src/Commands/FileGenerators/ModulePanelProviderClassGenerator.php`, optionally emit a soft `->launcher(...)` chain (icon/sort) when documenting multi-panel UX. Prefer comment + README over a hard import unless `class_exists` can gate the generated snippet. Generator already sets `->brandName()` and `->colors(['primary' => Color::Amber])` (primary now doubles as launcher accent when unset).
4. **Docs polish** — multi-panel modules UX = global waffle + each module panel’s own resources as nav; recommend `composer require coolsam/filament-panel-launcher` when `mode` includes panels; note empty/unset accent uses panel primary.
5. **CHANGELOG** — entry for the `panels.launcher` behavior after merge (release workflow may auto-PR).

Out of scope unless asked: hard dependency on the launcher; replacing clusters UX; Filament Chrome / `NavigationType::App`.

---

## Layout of the tree

```
src/
  ModulesPlugin.php          # boot: panels nav group OR defer to launcher
  Commands/                  # module:filament:* generators
  Commands/FileGenerators/ModulePanelProviderClassGenerator.php
  Concerns/                  # CanGenerateModulePanels, etc.
  Enums/ConfigMode.php
  Facades/
config/filament-modules.php
tests/                       # Pest (Unit + feature helpers)
.github/workflows/           # run-tests, run-coverage, phpstan, changelog, dependabot
```

Scripts:

```bash
composer format          # pint
composer analyse         # phpstan
composer test            # pest
composer test-coverage   # pest + min 98%
composer lint            # pint + phpstan
```

---

## How to continue (agent prompt)

Open this repo as the workspace (`/home/smaosa/Projects/filament-modules`). Stay on `feature/panel-launcher-integration` while #194 is open; verify with `gh pr view 194 --json state` before pushing. Read this file first.

Suggested first moves:

1. Diagnose/fix Composer advisory failures on #194 CI; get checks green.
2. Add a Pest test for `shouldDeferPanelLinksToLauncher` / skipped nav registration.
3. Merge #194 into `5.x`.
4. Follow-up PR: generator `->launcher()` stub + README multi-panel waffle section.
5. Only touch `filament-panel-launcher` for bugs or a patch release/tag after #5.

Related plans (host):

- `~/.cursor/plans/panel_launcher_package_4cdb9d27.plan.md` (Modules follow-up section)
- `~/.cursor/plans/per_panel_launcher_api_56a1d42e.plan.md` (generator stub)

Rules: `.cursor/rules/pull-requests.mdc` — no “Made with Cursor” footers on PRs.

---

## Quick verify

```bash
cd /home/smaosa/Projects/filament-modules
gh pr view 194 --json state,url,statusCheckRollup
composer test
# optional path-repo for local launcher:
# composer config repositories.panel-launcher path ../filament-panel-launcher
# composer require coolsam/filament-panel-launcher:@dev --no-update && composer update coolsam/filament-panel-launcher
```
