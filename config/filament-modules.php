<?php

use Coolsam\Modules\Enums\ConfigMode;
use Filament\Support\Icons\Heroicon;

// config for Coolsam/Modules
return [
    // 'panels', 'plugins', or 'both' — how ModulesPlugin registers module plugins and panel nav links.
    'mode' => ConfigMode::BOTH->value,
    // Auto-register module *Plugin.php classes on the host panel when mode is plugins or both.
    'auto-register-plugins' => true,
    'clusters' => [
        'enabled' => true, // whether to enable the clusters feature which allows you to group each module's filament resources and pages into a cluster
        'use-top-navigation' => true, // display the main cluster menu in the top navigation and the sub-navigation in the side menu, which improves the UI
    ],
    'panels' => [
        'group' => 'modules::modules.panels', // translation key (or plain label) for the panels nav group
        'group-icon' => Heroicon::OutlinedRectangleStack,
        'group-sort' => 0, // the sort order of the panels group in the navigation
        'open-in-new-tab' => false, // whether to open the panels in a new tab
        /*
         | Default for v5.4+: prefer the waffle panel launcher.
         | coolsam/modules requires coolsam/filament-panel-launcher;
         | when true, ModulesPlugin skips the classic Panels navigation group.
         | Set false only if you need the legacy host Panels nav links.
         */
        'launcher' => true,
    ],
];
