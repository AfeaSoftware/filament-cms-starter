<?php

declare(strict_types=1);

use Afea\Cms\Starter\Modules\Module;
use Afea\Cms\Starter\Support\PanelPluginInjector;

function seedPanelFile(string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), 'afea-panel-').'.php';
    file_put_contents($path, $contents);

    return $path;
}

afterEach(function (): void {
    foreach (glob(sys_get_temp_dir().'/afea-panel-*') ?: [] as $tmp) {
        @unlink($tmp);
    }
});

it('injects a plugin call before the panel return terminator', function (): void {
    $source = <<<'PHP'
<?php

return $panel
    ->id('admin')
    ->path('admin');
PHP;

    $file = seedPanelFile($source);

    $module = new Module(
        id: 'blog',
        label: 'Blog',
        composerName: 'afea/filament-blog',
        installCommand: 'afea:install:blog',
        pluginClass: 'Afea\\Cms\\Blog\\Filament\\BlogPlugin',
    );

    $result = PanelPluginInjector::inject($file, [$module]);

    $patched = (string) file_get_contents($file);

    expect($result['injected'])->toBe(['blog'])
        ->and($result['skipped'])->toBe([])
        ->and($patched)->toContain('->plugin(\\Afea\\Cms\\Blog\\Filament\\BlogPlugin::make())');
});

it('skips plugins that are already present', function (): void {
    $source = <<<'PHP'
<?php

return $panel
    ->id('admin')
    ->plugin(\Afea\Cms\Blog\Filament\BlogPlugin::make());
PHP;

    $file = seedPanelFile($source);

    $module = new Module(
        id: 'blog',
        label: 'Blog',
        composerName: 'afea/filament-blog',
        installCommand: 'afea:install:blog',
        pluginClass: 'Afea\\Cms\\Blog\\Filament\\BlogPlugin',
    );

    $result = PanelPluginInjector::inject($file, [$module]);

    expect($result['injected'])->toBe([])
        ->and($result['skipped'])->toBe(['blog']);

    // Idempotent: file should not grow
    $contents = (string) file_get_contents($file);
    $count = substr_count($contents, 'BlogPlugin::make');
    expect($count)->toBe(1);
});

it('injects multiple plugins in one pass', function (): void {
    $source = <<<'PHP'
<?php

return $panel
    ->id('admin');
PHP;

    $file = seedPanelFile($source);

    $modules = [
        new Module('blog', 'Blog', 'afea/filament-blog', 'afea:install:blog', 'Afea\\Cms\\Blog\\Filament\\BlogPlugin'),
        new Module('popup', 'Popup', 'afea/filament-popup', 'afea:install:popup', 'Afea\\Cms\\Popup\\Filament\\PopupPlugin'),
    ];

    $result = PanelPluginInjector::inject($file, $modules);

    $patched = (string) file_get_contents($file);

    expect($result['injected'])->toBe(['blog', 'popup'])
        ->and($patched)->toContain('BlogPlugin::make()')
        ->and($patched)->toContain('PopupPlugin::make()');
});

it('throws when the file is missing', function (): void {
    expect(fn () => PanelPluginInjector::inject('/nonexistent/Panel.php', []))
        ->toThrow(RuntimeException::class);
});
