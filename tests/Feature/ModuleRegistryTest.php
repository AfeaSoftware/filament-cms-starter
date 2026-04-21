<?php

declare(strict_types=1);

use Afea\Cms\Starter\Modules\Module;
use Afea\Cms\Starter\Modules\ModuleRegistry;

it('lists every first-party module', function (): void {
    $ids = collect(ModuleRegistry::all())->pluck('id')->all();

    expect($ids)->toContain(
        'blog', 'pages', 'popup', 'redirect', 'faq', 'testimonials',
        'partners', 'positions', 'hero', 'files', 'media', 'settings',
    );
});

it('finds modules by id', function (): void {
    $blog = ModuleRegistry::find('blog');

    expect($blog)->toBeInstanceOf(Module::class)
        ->and($blog->pluginClass)->toBe('Afea\\Cms\\Blog\\Filament\\BlogPlugin')
        ->and($blog->installCommand)->toBe('afea:install:blog')
        ->and($blog->hasRouting)->toBeTrue();
});

it('returns null for unknown ids', function (): void {
    expect(ModuleRegistry::find('nope'))->toBeNull();
});

it('exposes label options keyed by id', function (): void {
    $options = ModuleRegistry::options();

    expect($options)->toHaveKey('blog')
        ->and($options['blog'])->toBe('Blog');
});

it('selects everything by default except positions', function (): void {
    $defaults = ModuleRegistry::defaultSelection();

    expect($defaults)->toContain('blog', 'pages', 'popup', 'faq')
        ->and($defaults)->not->toContain('positions');
});

it('flags routing-aware modules', function (): void {
    $routed = collect(ModuleRegistry::all())
        ->filter(fn (Module $m): bool => $m->hasRouting)
        ->pluck('id')
        ->all();

    expect($routed)->toEqualCanonicalizing(['blog', 'pages', 'positions']);
});
