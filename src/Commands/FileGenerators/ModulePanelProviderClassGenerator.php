<?php

namespace Coolsam\Modules\Commands\FileGenerators;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Commands\FileGenerators\ClassGenerator;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Str;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Nette\PhpGenerator\ClassType;
use Nette\PhpGenerator\Literal;
use Nette\PhpGenerator\Method;
use Nwidart\Modules\Module;

class ModulePanelProviderClassGenerator extends ClassGenerator
{
    public ?Module $module;

    final public function __construct(
        protected string $fqn,
        protected string $id,
        protected string $moduleName,
        protected string $navigationLabel,
        protected bool $isDefault = false,
    ) {
        $this->module = \Nwidart\Modules\Facades\Module::find($this->moduleName);
        if (! $this->module) {
            throw new \InvalidArgumentException("Module '{$this->moduleName}' not found.");
        }
    }

    public function getNamespace(): string
    {
        return $this->extractNamespace($this->getFqn());
    }

    /**
     * @return array<string>
     */
    public function getImports(): array
    {
        $imports = [
            Panel::class,
            $this->getExtends(),
            Color::class,
            Width::class,
            Dashboard::class,
            AccountWidget::class,
            FilamentInfoWidget::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            AuthenticateSession::class,
            ShareErrorsFromSession::class,
            $this->getCsrfMiddlewareClass(),
            SubstituteBindings::class,
            DisableBladeIconComponents::class,
            DispatchServingFilamentEvent::class,
            Authenticate::class,
        ];

        // Classic nav (no active waffle launcher): include Back Home imports.
        if ($this->shouldIncludeBackHomeNavItem()) {
            $imports[] = NavigationItem::class;
            $imports[] = Heroicon::class;
        }

        return $imports;
    }

    public function getBasename(): string
    {
        return class_basename($this->getFqn());
    }

    public function getExtends(): string
    {
        return PanelProvider::class;
    }

    protected function addMethodsToClass(ClassType $class): void
    {
        $this->addPanelMethodToClass($class);
        $this->addNavigationLabelMethodToClass($class);
    }

    public function getModule(): Module
    {
        return $this->module;
    }

    protected function addPanelMethodToClass(ClassType $class): void
    {
        $method = $class->addMethod('panel')
            ->setPublic()
            ->setReturnType(Panel::class)
            ->setBody($this->generatePanelMethodBody());
        $method->addParameter('panel')
            ->setType(Panel::class);

        $this->configurePanelMethod($method);
    }

    protected function addNavigationLabelMethodToClass(ClassType $class): void
    {
        $class->addMethod('getNavigationLabel')
            ->setPublic()
            ->setReturnType('string')
            ->setBody($this->generateNavigationLabelMethodBody());
    }

    protected function generateNavigationLabelMethodBody(): string
    {
        $navigationLabel = $this->navigationLabel;

        return new Literal(
            <<<PHP
                return __("$navigationLabel");
            PHP,
        );
    }

    public function generatePanelMethodBody(): string
    {
        $isDefault = $this->isDefault();

        $defaultOutput = $isDefault
            ? <<<'PHP'

                    ->default()
                PHP
            : '';

        // Module panels are rarely the app default; still expose Filament login
        // so unauthenticated visits do not fall back to a missing route('login').
        $loginOutput = <<<'PHP'

                    ->login()
            PHP;

        $id = str($this->getId())->kebab()->lower()->toString();
        $panelId = str($id)->prepend('-')->prepend($this->getModule()->getKebabName())->toString();
        $urlPath = str($id)->prepend('/')->prepend($this->getModule()->getKebabName())->toString();
        $label = $this->getModule()->getTitle() . ' ' . str($id)->studly()->snake()->title()->replace(['_', '-'], ' ')->toString();
        $componentsDirectory = Str::studly($panelId);
        $componentsNamespace = (Str::studly($panelId) . '\\');

        $rootNamespace = str($this->getModule()->namespace())->rtrim('\\')->append('\\')->toString();
        $moduleName = $this->getModule()->getName();

        $backHomeOutput = $this->shouldIncludeBackHomeNavItem()
            ? <<<PHP

                    ->navigationItems([
                        {$this->simplifyFqn(NavigationItem::class)}::make()
                            ->label(__('modules::modules.back_home'))
                            ->sort(-1000)
                            ->icon({$this->simplifyFqn(Heroicon::class)}::OutlinedHomeModern)
                            ->url(fn (): string => filament()->getDefaultPanel()->getUrl()),
                    ])
                PHP
            : '';

        return new Literal(
            <<<PHP
                \$separator = DIRECTORY_SEPARATOR;
                return \$panel{$defaultOutput}
                    ->id(?)
                    ->path(?){$loginOutput}
                    ->brandName(\$this->getNavigationLabel())
                    ->colors([
                        'primary' => {$this->simplifyFqn(Color::class)}::Amber,
                    ])
                    ->maxContentWidth({$this->simplifyFqn(Width::class)}::Full)
                    ->discoverResources(in: module("$moduleName", true)->appPath("Filament{\$separator}{$componentsDirectory}{\$separator}Resources"), for: module("$moduleName", true)->appNamespace('Filament\\{$componentsNamespace}Resources'))
                    ->discoverPages(in:module("$moduleName", true)->appPath("Filament{\$separator}{$componentsDirectory}{\$separator}Pages"), for: module("$moduleName", true)->appNamespace('Filament\\{$componentsNamespace}Pages'))
                    ->pages([
                        {$this->simplifyFqn(Dashboard::class)}::class,
                    ])
                    ->discoverWidgets(in:module("$moduleName", true)->appPath("Filament{\$separator}{$componentsDirectory}{\$separator}Widgets"), for: module("$moduleName", true)->appNamespace('Filament\\{$componentsNamespace}Widgets'))
                    ->widgets([
                        {$this->simplifyFqn(AccountWidget::class)}::class,
                        {$this->simplifyFqn(FilamentInfoWidget::class)}::class,
                    ])
                    ->discoverClusters(in: module("$moduleName", true)->appPath("Filament{\$separator}{$componentsDirectory}{\$separator}Clusters"), for: module("$moduleName", true)->appNamespace('Filament\\{$componentsNamespace}Clusters'))
                    ->middleware([
                        {$this->simplifyFqn(EncryptCookies::class)}::class,
                        {$this->simplifyFqn(AddQueuedCookiesToResponse::class)}::class,
                        {$this->simplifyFqn(StartSession::class)}::class,
                        {$this->simplifyFqn(AuthenticateSession::class)}::class,
                        {$this->simplifyFqn(ShareErrorsFromSession::class)}::class,
                        {$this->simplifyFqn($this->getCsrfMiddlewareClass())}::class,
                        {$this->simplifyFqn(SubstituteBindings::class)}::class,
                        {$this->simplifyFqn(DisableBladeIconComponents::class)}::class,
                        {$this->simplifyFqn(DispatchServingFilamentEvent::class)}::class,
                    ])
                    ->authMiddleware([
                        {$this->simplifyFqn(Authenticate::class)}::class,
                    ]){$backHomeOutput};
                PHP,
            [$panelId, $urlPath],
        );
    }

    /**
     * Classic panel switching needs a return link on module panels.
     * When the waffle launcher owns switching, Back Home is redundant.
     */
    protected function shouldIncludeBackHomeNavItem(): bool
    {
        if (! config('filament-modules.panels.launcher', true)) {
            return true;
        }

        return ! class_exists(\Coolsam\PanelLauncher\PanelLauncherPlugin::class);
    }

    protected function configurePanelMethod(Method $method): void {}

    public function getFqn(): string
    {
        return $this->fqn;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    /**
     * @return class-string
     */
    protected function getCsrfMiddlewareClass(): string
    {
        return class_exists(PreventRequestForgery::class)
            ? PreventRequestForgery::class
            : VerifyCsrfToken::class;
    }
}
