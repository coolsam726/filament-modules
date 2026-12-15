<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

test('translator namespace resolves english keys', function () {
    expect(__('modules::modules.panels'))->toBe('Panels')
        ->and(__('modules::modules.back_home'))->toBe('Back Home');
});

test('german locale resolves keys', function () {
    $this->app->setLocale('de');

    expect(__('modules::modules.panels'))->toBe('Panels')
        ->and(__('modules::modules.back_home'))->toBe('Zurück zur Startseite');
});

test('arabic and japanese spot checks', function () {
    $this->app->setLocale('ar');
    expect(__('modules::modules.panels'))->toBe('اللوحات')
        ->and(__('modules::modules.back_home'))->toBe('العودة للرئيسية');

    $this->app->setLocale('ja');
    expect(__('modules::modules.panels'))->toBe('パネル')
        ->and(__('modules::modules.back_home'))->toBe('ホームに戻る');
});

test('all filament locales have translation files', function () {
    $packageRoot = dirname(__DIR__, 2);
    $filamentLocales = collect(File::directories("{$packageRoot}/vendor/filament/filament/resources/lang"))
        ->map(fn (string $path): string => basename($path))
        ->sort()
        ->values()
        ->all();

    expect($filamentLocales)->not->toBeEmpty();

    $requiredKeys = ['panels', 'back_home'];

    foreach ($filamentLocales as $locale) {
        $path = "{$packageRoot}/resources/lang/{$locale}/modules.php";
        expect(File::exists($path))->toBeTrue("Missing translation file for locale [{$locale}]");

        /** @var array<string, mixed> $translations */
        $translations = require $path;
        expect($translations)->toBeArray();

        foreach ($requiredKeys as $key) {
            expect($translations)->toHaveKey($key)
                ->and($translations[$key])->toBeString()
                ->and(trim($translations[$key]))->not->toBe('');
        }
    }
});

test('translations are publishable', function () {
    $this->artisan('vendor:publish', [
        '--tag' => 'modules-translations',
    ])->assertSuccessful();

    expect(File::exists(lang_path('vendor/modules/en/modules.php')))->toBeTrue();
});
