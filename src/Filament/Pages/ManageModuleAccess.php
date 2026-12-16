<?php

namespace Coolsam\Modules\Filament\Pages;

use BackedEnum;
use Coolsam\Modules\Access\ModuleAccessManager;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageModuleAccess extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $slug = 'module-access';

    protected static bool $isDiscovered = false;

    /**
     * @var array<string, mixed>
     */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('modules::modules.module_access');
    }

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return config('filament-modules.access.navigation_group');
    }

    public static function getNavigationSort(): ?int
    {
        $sort = config('filament-modules.access.navigation_sort', 50);

        return is_int($sort) ? $sort : 50;
    }

    public function getTitle(): string | Htmlable
    {
        return __('modules::modules.module_access');
    }

    public function getSubheading(): string | Htmlable | null
    {
        return __('modules::modules.module_access_subheading');
    }

    public static function canAccess(): bool
    {
        if (! (bool) config('filament-modules.access.enabled', false)) {
            return false;
        }

        return app(ModuleAccessManager::class)->userCanManage(Auth::user());
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $manager = app(ModuleAccessManager::class);
        $firstModule = $manager->globallyEnabledModules()->first();

        $this->form->fill([
            'module' => $firstModule?->getName(),
            'team_ids' => [],
            'user_ids' => [],
            'team' => null,
            'user' => null,
            'team_modules' => [],
            'user_modules' => [],
        ]);

        $this->loadGranteesForSelectedModule();
    }

    public function form(Schema $schema): Schema
    {
        $manager = app(ModuleAccessManager::class);
        $hasTeams = $manager->hasTeamModel();

        $moduleOptions = $manager->globallyEnabledModules()
            ->mapWithKeys(fn ($module) => [$module->getName() => $module->getName()])
            ->all();

        $tabs = [
            Tab::make('by_module')
                ->label($hasTeams
                    ? __('modules::modules.access_tab_by_module_teams')
                    : __('modules::modules.access_tab_by_module_users'))
                ->schema([
                    Select::make('module')
                        ->label(__('modules::modules.access_module'))
                        ->options($moduleOptions)
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn () => $this->loadGranteesForSelectedModule()),
                    Section::make($hasTeams
                        ? __('modules::modules.access_teams_for_module')
                        : __('modules::modules.access_users_for_module'))
                        ->schema([
                            CheckboxList::make($hasTeams ? 'team_ids' : 'user_ids')
                                ->label($hasTeams
                                    ? __('modules::modules.access_teams')
                                    : __('modules::modules.access_users'))
                                ->options(fn (): array => $hasTeams
                                    ? $this->teamOptions()
                                    : $this->userOptions())
                                ->searchable()
                                ->bulkToggleable()
                                ->columns(2),
                        ]),
                ]),
        ];

        if ($hasTeams) {
            $tabs[] = Tab::make('by_team')
                ->label(__('modules::modules.access_tab_by_team'))
                ->schema([
                    Select::make('team')
                        ->label(__('modules::modules.access_team'))
                        ->options(fn (): array => $this->teamOptions())
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(fn () => $this->loadModulesForSelectedTeam()),
                    CheckboxList::make('team_modules')
                        ->label(__('modules::modules.access_modules'))
                        ->options($moduleOptions)
                        ->searchable()
                        ->bulkToggleable()
                        ->columns(2),
                ]);

            $tabs[] = Tab::make('exceptions')
                ->label(__('modules::modules.access_tab_exceptions'))
                ->schema([
                    Select::make('user')
                        ->label(__('modules::modules.access_user'))
                        ->options(fn (): array => $this->userOptions())
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(fn () => $this->loadModulesForSelectedUser()),
                    CheckboxList::make('user_modules')
                        ->label(__('modules::modules.access_modules'))
                        ->options($moduleOptions)
                        ->searchable()
                        ->bulkToggleable()
                        ->columns(2)
                        ->helperText(__('modules::modules.access_exceptions_help')),
                ]);
        } else {
            $tabs[] = Tab::make('by_user')
                ->label(__('modules::modules.access_tab_by_user'))
                ->schema([
                    Select::make('user')
                        ->label(__('modules::modules.access_user'))
                        ->options(fn (): array => $this->userOptions())
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(fn () => $this->loadModulesForSelectedUser()),
                    CheckboxList::make('user_modules')
                        ->label(__('modules::modules.access_modules'))
                        ->options($moduleOptions)
                        ->searchable()
                        ->bulkToggleable()
                        ->columns(2),
                ]);
        }

        return $schema
            ->components([
                Tabs::make('accessTabs')
                    ->tabs($tabs)
                    ->persistTabInQueryString('accessTab'),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label(__('modules::modules.access_save'))
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $manager = app(ModuleAccessManager::class);
        $state = $this->form->getState();
        $hasTeams = $manager->hasTeamModel();

        if (filled($state['module'] ?? null)) {
            $moduleName = (string) $state['module'];

            if ($hasTeams) {
                $teamModel = $manager->resolveTeamModel();
                $ids = array_values(array_filter((array) ($state['team_ids'] ?? [])));
                $teams = $teamModel
                    ? $teamModel::query()->whereIn((new $teamModel)->getKeyName(), $ids)->get()->all()
                    : [];
                $manager->syncTeamsForModule($moduleName, $teams);
            } else {
                $userModel = $manager->resolveUserModel();
                $ids = array_values(array_filter((array) ($state['user_ids'] ?? [])));
                $users = $userModel::query()->whereIn((new $userModel)->getKeyName(), $ids)->get()->all();
                $manager->syncUsersForModule($moduleName, $users);
            }
        }

        if ($hasTeams && filled($state['team'] ?? null)) {
            $teamModel = $manager->resolveTeamModel();
            $team = $teamModel::query()->find($state['team']);

            if ($team instanceof Model) {
                $manager->syncForGrantee($team, array_values(array_filter((array) ($state['team_modules'] ?? []))));
            }
        }

        if (filled($state['user'] ?? null)) {
            $userModel = $manager->resolveUserModel();
            $user = $userModel::query()->find($state['user']);

            if ($user instanceof Model) {
                $manager->syncForGrantee($user, array_values(array_filter((array) ($state['user_modules'] ?? []))));
            }
        }

        Notification::make()
            ->title(__('modules::modules.access_saved'))
            ->success()
            ->send();
    }

    protected function loadGranteesForSelectedModule(): void
    {
        $manager = app(ModuleAccessManager::class);
        $moduleName = $this->data['module'] ?? null;

        if (! filled($moduleName)) {
            return;
        }

        if ($manager->hasTeamModel()) {
            $teamModel = $manager->resolveTeamModel();
            $type = (new $teamModel)->getMorphClass();
            $this->data['team_ids'] = $manager->granteeKeysForModule((string) $moduleName, $type)
                ->map(fn ($id) => (string) $id)
                ->all();
        } else {
            $userModel = $manager->resolveUserModel();
            $type = (new $userModel)->getMorphClass();
            $this->data['user_ids'] = $manager->granteeKeysForModule((string) $moduleName, $type)
                ->map(fn ($id) => (string) $id)
                ->all();
        }
    }

    protected function loadModulesForSelectedTeam(): void
    {
        $manager = app(ModuleAccessManager::class);
        $teamModel = $manager->resolveTeamModel();
        $teamId = $this->data['team'] ?? null;

        if ($teamModel === null || ! filled($teamId)) {
            $this->data['team_modules'] = [];

            return;
        }

        $team = $teamModel::query()->find($teamId);

        $this->data['team_modules'] = $team instanceof Model
            ? $manager->grantedModuleNamesFor($team)->all()
            : [];
    }

    protected function loadModulesForSelectedUser(): void
    {
        $manager = app(ModuleAccessManager::class);
        $userModel = $manager->resolveUserModel();
        $userId = $this->data['user'] ?? null;

        if (! filled($userId)) {
            $this->data['user_modules'] = [];

            return;
        }

        $user = $userModel::query()->find($userId);

        $this->data['user_modules'] = $user instanceof Model
            ? $manager->grantedModuleNamesFor($user)->all()
            : [];
    }

    /**
     * @return array<string, string>
     */
    protected function teamOptions(): array
    {
        $manager = app(ModuleAccessManager::class);
        $teamModel = $manager->resolveTeamModel();

        if ($teamModel === null) {
            return [];
        }

        return $teamModel::query()
            ->orderBy((new $teamModel)->getKeyName())
            ->limit(500)
            ->get()
            ->mapWithKeys(function (Model $team): array {
                $label = $team->getAttribute('name')
                    ?? $team->getAttribute('title')
                    ?? (string) $team->getKey();

                return [(string) $team->getKey() => (string) $label];
            })
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected function userOptions(): array
    {
        $userModel = app(ModuleAccessManager::class)->resolveUserModel();

        return $userModel::query()
            ->orderBy((new $userModel)->getKeyName())
            ->limit(500)
            ->get()
            ->mapWithKeys(function (Model $user): array {
                $label = $user->getAttribute('name')
                    ?? $user->getAttribute('email')
                    ?? (string) $user->getKey();

                $email = $user->getAttribute('email');
                if (is_string($email) && $email !== '' && $label !== $email) {
                    $label = "{$label} ({$email})";
                }

                return [(string) $user->getKey() => (string) $label];
            })
            ->all();
    }
}
