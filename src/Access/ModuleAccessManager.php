<?php

namespace Coolsam\Modules\Access;

use Coolsam\Modules\Models\ModuleAccessGrant;
use Filament\Facades\Filament;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Nwidart\Modules\Facades\Module as ModuleFacade;
use Nwidart\Modules\Module as NwidartModule;

class ModuleAccessManager
{
    public function isEnabled(): bool
    {
        return (bool) config('filament-modules.access.enabled', false);
    }

    /**
     * @return class-string<Model>|null
     */
    public function resolveTeamModel(): ?string
    {
        $configured = config('filament-modules.access.team_model');

        if (is_string($configured) && $configured !== '' && class_exists($configured)) {
            return $configured;
        }

        try {
            $tenantModel = Filament::getTenantModel();
        } catch (\Throwable) {
            return null;
        }

        return is_string($tenantModel) && $tenantModel !== '' && class_exists($tenantModel)
            ? $tenantModel
            : null;
    }

    public function hasTeamModel(): bool
    {
        return $this->resolveTeamModel() !== null;
    }

    /**
     * @return class-string<Authenticatable&Model>
     */
    public function resolveUserModel(): string
    {
        $configured = config('filament-modules.access.user_model');

        if (is_string($configured) && $configured !== '' && class_exists($configured)) {
            /** @var class-string<Authenticatable&Model> $configured */
            return $configured;
        }

        /** @var class-string<Authenticatable&Model> $default */
        $default = config('auth.providers.users.model');

        return $default;
    }

    public function normalizeModuleName(string $moduleName): string
    {
        $module = ModuleFacade::find($moduleName);

        return $module instanceof NwidartModule
            ? $module->getName()
            : str($moduleName)->studly()->toString();
    }

    public function allows(
        string $moduleName,
        ?Authenticatable $user = null,
        ?Model $team = null,
        ?Panel $panel = null,
    ): bool {
        $normalized = $this->normalizeModuleName($moduleName);
        $module = ModuleFacade::find($normalized);

        if (! $module instanceof NwidartModule || ! $module->isEnabled()) {
            return false;
        }

        if (! $this->isEnabled()) {
            return true;
        }

        $user ??= auth()->user();

        if ($user instanceof Authenticatable && $this->userBypasses($user)) {
            return true;
        }

        if ($user instanceof Model && $this->granteeHasGrant($normalized, $user)) {
            return true;
        }

        $team ??= $this->currentTenant();

        if ($team instanceof Model && $this->granteeHasGrant($normalized, $team)) {
            return true;
        }

        // canAccessPanel often runs before Filament IdentifyTenant, so there is
        // no current tenant yet. Fall back to any team the user belongs to that
        // holds a grant for this module.
        if ($team === null && $user instanceof Authenticatable && $this->hasTeamModel()) {
            foreach ($this->teamsForUser($user, $panel) as $memberTeam) {
                if ($this->granteeHasGrant($normalized, $memberTeam)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Teams / tenants the user belongs to (HasTenants or a teams() relation).
     *
     * @return Collection<int, Model>
     */
    public function teamsForUser(Authenticatable $user, ?Panel $panel = null): Collection
    {
        if (! $this->hasTeamModel()) {
            return collect();
        }

        if ($user instanceof HasTenants) {
            if (! $panel instanceof Panel) {
                try {
                    $panel = Filament::getCurrentPanel() ?? Filament::getDefaultPanel();
                } catch (\Throwable) {
                    $panel = null;
                }
            }

            if ($panel instanceof Panel) {
                return collect($user->getTenants($panel))
                    ->filter(fn (mixed $tenant): bool => $tenant instanceof Model)
                    ->values();
            }
        }

        if ($user instanceof Model && method_exists($user, 'teams')) {
            $relation = $user->teams();

            if ($relation instanceof Relation) {
                return $relation->get()->filter(fn (mixed $team): bool => $team instanceof Model)->values();
            }
        }

        return collect();
    }

    public function userBypasses(Authenticatable $user): bool
    {
        $ability = config('filament-modules.access.bypass_permission');

        if (! is_string($ability) || $ability === '') {
            return false;
        }

        return Gate::forUser($user)->check($ability);
    }

    public function userCanManage(?Authenticatable $user = null): bool
    {
        $user ??= auth()->user();

        if (! $user instanceof Authenticatable) {
            return false;
        }

        $ability = config('filament-modules.access.manage_permission', 'manage-module-access');

        if (! is_string($ability) || $ability === '') {
            return false;
        }

        return Gate::forUser($user)->check($ability);
    }

    public function currentTenant(): ?Model
    {
        try {
            $tenant = Filament::getTenant();
        } catch (\Throwable) {
            return null;
        }

        return $tenant instanceof Model ? $tenant : null;
    }

    public function granteeHasGrant(string $moduleName, Model $grantee): bool
    {
        $normalized = $this->normalizeModuleName($moduleName);

        return ModuleAccessGrant::query()
            ->where('module_name', $normalized)
            ->where('grantee_type', $grantee->getMorphClass())
            ->where('grantee_id', $grantee->getKey())
            ->exists();
    }

    public function grant(string $moduleName, Model $grantee): ModuleAccessGrant
    {
        $normalized = $this->normalizeModuleName($moduleName);

        return ModuleAccessGrant::query()->firstOrCreate([
            'module_name' => $normalized,
            'grantee_type' => $grantee->getMorphClass(),
            'grantee_id' => $grantee->getKey(),
        ]);
    }

    public function revoke(string $moduleName, Model $grantee): void
    {
        $normalized = $this->normalizeModuleName($moduleName);

        ModuleAccessGrant::query()
            ->where('module_name', $normalized)
            ->where('grantee_type', $grantee->getMorphClass())
            ->where('grantee_id', $grantee->getKey())
            ->delete();
    }

    /**
     * @param  array<int, string>  $moduleNames
     */
    public function syncForGrantee(Model $grantee, array $moduleNames): void
    {
        $normalized = collect($moduleNames)
            ->filter()
            ->map(fn (string $name): string => $this->normalizeModuleName($name))
            ->unique()
            ->values();

        $existing = ModuleAccessGrant::query()
            ->where('grantee_type', $grantee->getMorphClass())
            ->where('grantee_id', $grantee->getKey())
            ->pluck('module_name');

        $toRemove = $existing->diff($normalized);
        $toAdd = $normalized->diff($existing);

        if ($toRemove->isNotEmpty()) {
            ModuleAccessGrant::query()
                ->where('grantee_type', $grantee->getMorphClass())
                ->where('grantee_id', $grantee->getKey())
                ->whereIn('module_name', $toRemove->all())
                ->delete();
        }

        foreach ($toAdd as $moduleName) {
            $this->grant($moduleName, $grantee);
        }
    }

    /**
     * @param  array<int, Model>  $grantees
     */
    public function syncGranteesForModule(string $moduleName, array $grantees, string $granteeType): void
    {
        $normalized = $this->normalizeModuleName($moduleName);

        $desiredKeys = collect($grantees)
            ->filter(fn ($grantee): bool => $grantee instanceof Model)
            ->map(fn (Model $grantee) => (string) $grantee->getKey())
            ->unique()
            ->values();

        $existing = ModuleAccessGrant::query()
            ->where('module_name', $normalized)
            ->where('grantee_type', $granteeType)
            ->pluck('grantee_id')
            ->map(fn ($id) => (string) $id);

        $toRemove = $existing->diff($desiredKeys);

        if ($toRemove->isNotEmpty()) {
            ModuleAccessGrant::query()
                ->where('module_name', $normalized)
                ->where('grantee_type', $granteeType)
                ->whereIn('grantee_id', $toRemove->all())
                ->delete();
        }

        $existingSet = $existing->flip();

        foreach ($grantees as $grantee) {
            if (! $grantee instanceof Model) {
                continue;
            }

            if ($existingSet->has((string) $grantee->getKey())) {
                continue;
            }

            $this->grant($normalized, $grantee);
        }
    }

    /**
     * @param  array<int, Model>  $teams
     */
    public function syncTeamsForModule(string $moduleName, array $teams): void
    {
        $teamModel = $this->resolveTeamModel();

        if ($teamModel === null) {
            return;
        }

        $this->syncGranteesForModule(
            $moduleName,
            $teams,
            (new $teamModel)->getMorphClass(),
        );
    }

    /**
     * @param  array<int, Model>  $users
     */
    public function syncUsersForModule(string $moduleName, array $users): void
    {
        $userModel = $this->resolveUserModel();

        $this->syncGranteesForModule(
            $moduleName,
            $users,
            (new $userModel)->getMorphClass(),
        );
    }

    /**
     * Globally enabled modules intersected with grants for the actor.
     *
     * @return Collection<int, NwidartModule>
     */
    public function modulesFor(?Authenticatable $user = null, ?Model $team = null): Collection
    {
        $user ??= auth()->user();
        $team ??= $this->currentTenant();

        return collect(ModuleFacade::allEnabled())
            ->filter(fn (NwidartModule $module): bool => $this->allows($module->getName(), $user, $team))
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    public function grantedModuleNamesFor(Model $grantee): Collection
    {
        return ModuleAccessGrant::query()
            ->where('grantee_type', $grantee->getMorphClass())
            ->where('grantee_id', $grantee->getKey())
            ->pluck('module_name')
            ->values();
    }

    /**
     * @return Collection<int, string|int>
     */
    public function granteeKeysForModule(string $moduleName, string $granteeType): Collection
    {
        $normalized = $this->normalizeModuleName($moduleName);

        return ModuleAccessGrant::query()
            ->where('module_name', $normalized)
            ->where('grantee_type', $granteeType)
            ->pluck('grantee_id')
            ->values();
    }

    /**
     * @return Collection<int, NwidartModule>
     */
    public function globallyEnabledModules(): Collection
    {
        return collect(ModuleFacade::allEnabled())->values();
    }
}
