<?php

namespace Coolsam\Modules\Traits;

use Coolsam\Modules\Access\ModuleAccessManager;
use Coolsam\Modules\Facades\FilamentModules;
use Filament\Panel;

/**
 * Use on your Authenticatable (User) model so panel launcher / Filament
 * `canAccessPanel` respects soft module access grants.
 *
 * ```php
 * use Coolsam\Modules\Traits\ChecksModulePanelAccess;
 *
 * class User extends Authenticatable
 * {
 *     use ChecksModulePanelAccess;
 * }
 * ```
 */
trait ChecksModulePanelAccess
{
    public function canAccessPanel(Panel $panel): bool
    {
        $moduleName = FilamentModules::findModuleNameForPanel($panel);

        if ($moduleName === null) {
            // Host / non-module panels stay available.
            return true;
        }

        return app(ModuleAccessManager::class)->allows($moduleName, $this, panel: $panel);
    }
}
