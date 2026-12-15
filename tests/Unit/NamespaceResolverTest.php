<?php

use Coolsam\Modules\Facades\FilamentModules;
use Coolsam\Modules\Support\NamespaceResolver;
use Nwidart\Modules\Facades\Module;

beforeEach(function () {
    app(NamespaceResolver::class)->flush();
});

test('resolve class reads namespace and type from an existing file', function () {
    $module = $this->createTestModule('Blog');
    $path = $module->appPath('Models' . DIRECTORY_SEPARATOR . 'Post.php');

    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }

    file_put_contents($path, <<<'PHP'
<?php

namespace Modules\Blog\Models;

class Post
{
}
PHP);

    expect(FilamentModules::resolveClass($path))->toBe('Modules\\Blog\\Models\\Post');
});

test('resolve class ignores Foo::class and anonymous class tokens', function () {
    $module = $this->createTestModule('Blog');
    $path = $module->appPath('Support' . DIRECTORY_SEPARATOR . 'UsesClassConstant.php');

    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }

    file_put_contents($path, <<<'PHP'
<?php

namespace Modules\Blog\Support;

use Modules\Blog\Models\Post;

class UsesClassConstant
{
    public function example(): string
    {
        $anonymous = new class {};

        return Post::class;
    }
}
PHP);

    expect(FilamentModules::resolveClass($path))->toBe('Modules\\Blog\\Support\\UsesClassConstant');
});

test('resolve class falls back to config for files that do not exist yet', function () {
    $module = $this->createTestModule('Blog');
    $path = $module->appPath('Filament' . DIRECTORY_SEPARATOR . 'Resources' . DIRECTORY_SEPARATOR . 'PostResource.php');

    expect(is_file($path))->toBeFalse();
    expect(FilamentModules::resolveClass($path))->toBe('Modules\\Blog\\Filament\\Resources\\PostResource');
});

test('resolve class does not truncate class names ending in php characters', function () {
    $modules = $this->modulesPath();
    $path = $modules . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Providers' . DIRECTORY_SEPARATOR . 'Sitemap.php';

    expect(FilamentModules::convertPathToNamespace($path))->toBe('Modules\\Providers\\Sitemap');
    expect(FilamentModules::convertPathToNamespace(
        $modules . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Providers' . DIRECTORY_SEPARATOR . 'Map.php',
    ))->toBe('Modules\\Providers\\Map');
});

test('module namespace preserves trailing separator for empty relative paths', function () {
    $module = $this->createTestModule('Blog');

    expect(FilamentModules::getModuleNamespace($module))->toBe('Modules\\Blog\\');
    expect(FilamentModules::getModuleNamespace($module, 'Filament\\Pages'))
        ->toBe('Modules\\Blog\\Filament\\Pages');
});

test('module namespace reads a custom composer psr-4 mapping', function () {
    $modulePath = $this->modulesPath() . DIRECTORY_SEPARATOR . 'Billing';
    mkdir($modulePath . DIRECTORY_SEPARATOR . 'app', 0755, true);

    file_put_contents($modulePath . DIRECTORY_SEPARATOR . 'module.json', json_encode([
        'name' => 'Billing',
        'alias' => 'billing',
        'providers' => [],
        'files' => [],
    ], JSON_THROW_ON_ERROR));

    file_put_contents($modulePath . DIRECTORY_SEPARATOR . 'composer.json', json_encode([
        'name' => 'acme/billing',
        'autoload' => [
            'psr-4' => [
                'Acme\\Crm\\Billing\\' => 'app/',
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    $this->clearModuleRepositoryCache();
    app(NamespaceResolver::class)->flush();

    $module = Module::findOrFail('Billing');
    $module->enable();

    expect(FilamentModules::getModuleNamespace($module))->toBe('Acme\\Crm\\Billing\\');
    expect(FilamentModules::getModuleNamespace($module, 'Models'))
        ->toBe('Acme\\Crm\\Billing\\Models');
});

test('module namespace reads a src subdirectory composer mapping', function () {
    $modulePath = $this->modulesPath() . DIRECTORY_SEPARATOR . 'Payments';
    mkdir($modulePath . DIRECTORY_SEPARATOR . 'src', 0755, true);
    mkdir($modulePath . DIRECTORY_SEPARATOR . 'app', 0755, true);

    file_put_contents($modulePath . DIRECTORY_SEPARATOR . 'module.json', json_encode([
        'name' => 'Payments',
        'alias' => 'payments',
        'providers' => [],
        'files' => [],
    ], JSON_THROW_ON_ERROR));

    file_put_contents($modulePath . DIRECTORY_SEPARATOR . 'composer.json', json_encode([
        'name' => 'vendor/payments',
        'autoload' => [
            'psr-4' => [
                'Vendor\\Payments\\' => 'src/',
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    file_put_contents($modulePath . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'PaymentsServiceProvider.php', <<<'PHP'
<?php

namespace Vendor\Payments;

class PaymentsServiceProvider
{
}
PHP);

    $this->clearModuleRepositoryCache();
    app(NamespaceResolver::class)->flush();

    $module = Module::findOrFail('Payments');
    $module->enable();

    expect(rtrim(FilamentModules::getModuleNamespace($module), '\\'))->toBe('Vendor\\Payments');
});

test('resolver caches and flush clears resolved classes', function () {
    $resolver = app(NamespaceResolver::class);
    $module = $this->createTestModule('Blog');
    $path = $module->appPath('Models' . DIRECTORY_SEPARATOR . 'Cached.php');

    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }

    file_put_contents($path, <<<'PHP'
<?php

namespace Modules\Blog\Models;

class Cached
{
}
PHP);

    expect($resolver->resolveClass($path))->toBe('Modules\\Blog\\Models\\Cached');
    expect($resolver->composerPsr4Prefixes())->not->toBeEmpty();
    expect($resolver->composerPsr4Prefixes())->toBe($resolver->composerPsr4Prefixes());

    unlink($path);
    expect($resolver->resolveClass($path))->toBe('Modules\\Blog\\Models\\Cached');

    $resolver->flush();
    expect($resolver->resolveClass($path))->toBe('Modules\\Blog\\Models\\Cached');
});

test('normalize path handles empty relative and parent segments', function () {
    $resolver = app(NamespaceResolver::class);

    expect($resolver->normalizePath(''))->toBe('');
    expect($resolver->normalizePath('/tmp/foo/../bar/./baz'))->toEndWith('/tmp/bar/baz');
});

test('resolve class returns null for empty path and non-module paths', function () {
    expect(FilamentModules::resolveClass(''))->toBeNull();
    expect(FilamentModules::resolveClass('/tmp/not-a-module/Foo.php'))->toBeNull();
});

test('resolve class reads interfaces traits and enums', function () {
    $module = $this->createTestModule('Blog');
    $dir = $module->appPath('Contracts');

    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    file_put_contents($dir . DIRECTORY_SEPARATOR . 'Publishable.php', <<<'PHP'
<?php

namespace Modules\Blog\Contracts;

interface Publishable
{
}
PHP);

    file_put_contents($dir . DIRECTORY_SEPARATOR . 'HasSlug.php', <<<'PHP'
<?php

namespace Modules\Blog\Contracts;

trait HasSlug
{
}
PHP);

    file_put_contents($dir . DIRECTORY_SEPARATOR . 'Status.php', <<<'PHP'
<?php

namespace Modules\Blog\Contracts;

enum Status: string
{
    case Draft = 'draft';
}
PHP);

    expect(FilamentModules::resolveClass($dir . DIRECTORY_SEPARATOR . 'Publishable.php'))
        ->toBe('Modules\\Blog\\Contracts\\Publishable');
    expect(FilamentModules::resolveClass($dir . DIRECTORY_SEPARATOR . 'HasSlug.php'))
        ->toBe('Modules\\Blog\\Contracts\\HasSlug');
    expect(FilamentModules::resolveClass($dir . DIRECTORY_SEPARATOR . 'Status.php'))
        ->toBe('Modules\\Blog\\Contracts\\Status');
});

test('glob helpers build patterns and list module files', function () {
    $module = $this->createTestModule('Blog');
    $providerDir = $module->appPath('Providers' . DIRECTORY_SEPARATOR . 'Filament');

    if (! is_dir($providerDir)) {
        mkdir($providerDir, 0755, true);
    }

    file_put_contents($providerDir . DIRECTORY_SEPARATOR . 'AdminPanelProvider.php', "<?php\n");

    $pattern = FilamentModules::globPattern($this->modulesPath(), '*', 'app', 'Providers', 'Filament', '*.php');
    expect($pattern)->toContain('Providers/Filament');

    $files = FilamentModules::globFiles($this->modulesPath(), 'Blog', 'app', 'Providers', 'Filament', '*.php');
    expect($files)->not->toBeEmpty();
});

test('find module name for path uses module json name', function () {
    $module = $this->createTestModule('Blog');
    $path = $module->appPath('Models' . DIRECTORY_SEPARATOR . 'Post.php');

    expect(FilamentModules::findModuleNameForPath($path))->toBe('Blog');
});

test('module namespace falls back to reading a provider file when composer maps are missing', function () {
    $modulePath = $this->modulesPath() . DIRECTORY_SEPARATOR . 'Legacy';
    $providers = $modulePath . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Providers';
    mkdir($providers, 0755, true);

    file_put_contents($modulePath . DIRECTORY_SEPARATOR . 'module.json', json_encode([
        'name' => 'Legacy',
        'alias' => 'legacy',
        'providers' => [],
        'files' => [],
    ], JSON_THROW_ON_ERROR));

    file_put_contents($providers . DIRECTORY_SEPARATOR . 'LegacyServiceProvider.php', <<<'PHP'
<?php

namespace Custom\Legacy\Providers;

class LegacyServiceProvider
{
}
PHP);

    $this->clearModuleRepositoryCache();
    app(NamespaceResolver::class)->flush();

    $module = Module::findOrFail('Legacy');
    $module->enable();

    expect(rtrim(FilamentModules::getModuleNamespace($module), '\\'))->toBe('Custom\\Legacy');
});

test('protected helpers cover relative path and prefix edge cases', function () {
    $resolver = app(NamespaceResolver::class);
    $method = new ReflectionMethod($resolver, 'resolveRelativeSegments');
    $method->setAccessible(true);

    expect($method->invoke($resolver, '//server/share/../folder'))->toBe('//server/folder');
    expect($method->invoke($resolver, '/a/./b/../c'))->toBe('/a/c');

    $strip = new ReflectionMethod($resolver, 'stripPhpExtension');
    $strip->setAccessible(true);
    expect($strip->invoke($resolver, 'Foo.PHP'))->toBe('Foo');

    $starts = new ReflectionMethod($resolver, 'pathStartsWith');
    $starts->setAccessible(true);
    expect($starts->invoke($resolver, 'abc', ''))->toBeFalse();
    expect($starts->invoke($resolver, 'abc/def', 'abc/'))->toBeTrue();

    $match = new ReflectionMethod($resolver, 'pathsMatch');
    $match->setAccessible(true);
    expect($match->invoke($resolver, 'same', 'same'))->toBeTrue();
    expect($match->invoke($resolver, 'same', 'other'))->toBeFalse();

    $normalize = new ReflectionMethod($resolver, 'normalizePrefixMap');
    $normalize->setAccessible(true);
    expect($normalize->invoke($resolver, [
        '' => ['/tmp'],
        'Acme\\' => '/tmp/acme',
        'Acme\\Blog\\' => ['/tmp/blog', '/tmp/blog-alt'],
    ]))->toHaveCount(3);

    $subdir = new ReflectionMethod($resolver, 'namespaceForModuleSubdirectory');
    $subdir->setAccessible(true);
    expect($subdir->invoke($resolver, [], ''))->toBeNull();
    expect($subdir->invoke($resolver, [
        ['prefix' => 'Acme\\Blog', 'dir' => '/tmp/modules/Blog/src'],
    ], '/tmp/modules/Blog'))->toBe('Acme\\Blog');

    $fromSource = new ReflectionMethod($resolver, 'namespaceFromModuleSource');
    $fromSource->setAccessible(true);
    $module = $this->createTestModule('Blog');
    expect($fromSource->invoke($resolver, $module, ''))->toBeNull();
    expect($fromSource->invoke($resolver, $module, '/tmp/does-not-exist'))->toBeNull();
});

test('composer map falls back when class loader is unavailable', function () {
    $resolver = new class extends NamespaceResolver
    {
        protected function composerPsr4Map(): array
        {
            $generated = base_path('vendor/composer/autoload_psr4.php');

            if (is_file($generated)) {
                $map = require $generated;

                if (is_array($map)) {
                    return $map;
                }
            }

            return [];
        }
    };

    expect($resolver->composerPsr4Prefixes())->not->toBeEmpty();
});
