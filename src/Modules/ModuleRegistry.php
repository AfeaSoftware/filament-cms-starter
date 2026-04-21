<?php

declare(strict_types=1);

namespace Afea\Cms\Starter\Modules;

/**
 * Canonical list of every first-party CMS module the starter knows about.
 *
 * Adding a new module is as simple as appending another `Module::make(...)`
 * entry — the installer flow, the "Hangi modülleri" prompt and the plugin
 * injection step all read from here.
 */
final class ModuleRegistry
{
    /**
     * @return array<int, Module>
     */
    public static function all(): array
    {
        return [
            Module::make(
                id: 'blog',
                label: 'Blog',
                composerName: 'afea/filament-blog',
                installCommand: 'afea:install:blog',
                pluginClass: 'Afea\\Cms\\Blog\\Filament\\BlogPlugin',
                hasRouting: true,
            ),
            Module::make(
                id: 'pages',
                label: 'Custom pages',
                composerName: 'afea/filament-pages',
                installCommand: 'afea:install:pages',
                pluginClass: 'Afea\\Cms\\Pages\\Filament\\PagesPlugin',
                hasRouting: true,
            ),
            Module::make(
                id: 'popup',
                label: 'Popups',
                composerName: 'afea/filament-popup',
                installCommand: 'afea:install:popup',
                pluginClass: 'Afea\\Cms\\Popup\\Filament\\PopupPlugin',
            ),
            Module::make(
                id: 'redirect',
                label: 'Redirects',
                composerName: 'afea/filament-redirect',
                installCommand: 'afea:install:redirect',
                pluginClass: 'Afea\\Cms\\Redirect\\Filament\\RedirectPlugin',
            ),
            Module::make(
                id: 'faq',
                label: 'FAQs',
                composerName: 'afea/filament-faq',
                installCommand: 'afea:install:faq',
                pluginClass: 'Afea\\Cms\\Faq\\Filament\\FaqPlugin',
            ),
            Module::make(
                id: 'testimonials',
                label: 'Testimonials',
                composerName: 'afea/filament-testimonials',
                installCommand: 'afea:install:testimonials',
                pluginClass: 'Afea\\Cms\\Testimonials\\Filament\\TestimonialsPlugin',
            ),
            Module::make(
                id: 'partners',
                label: 'Partners & references',
                composerName: 'afea/filament-partners',
                installCommand: 'afea:install:partners',
                pluginClass: 'Afea\\Cms\\Partners\\Filament\\PartnersPlugin',
            ),
            Module::make(
                id: 'positions',
                label: 'Career positions',
                composerName: 'afea/filament-positions',
                installCommand: 'afea:install:positions',
                pluginClass: 'Afea\\Cms\\Positions\\Filament\\PositionsPlugin',
                hasRouting: true,
                selectedByDefault: false,
            ),
            Module::make(
                id: 'hero',
                label: 'Hero banner',
                composerName: 'afea/filament-hero',
                installCommand: 'afea:install:hero',
                pluginClass: 'Afea\\Cms\\Hero\\Filament\\HeroPlugin',
            ),
            Module::make(
                id: 'files',
                label: 'File manager',
                composerName: 'afea/filament-files',
                installCommand: 'afea:install:files',
                pluginClass: 'Afea\\Cms\\Files\\Filament\\FilesPlugin',
            ),
            Module::make(
                id: 'media',
                label: 'Media gallery',
                composerName: 'afea/filament-media',
                installCommand: 'afea:install:media',
                pluginClass: 'Afea\\Cms\\Media\\Filament\\MediaPlugin',
            ),
            Module::make(
                id: 'settings',
                label: 'Settings cluster',
                composerName: 'afea/filament-settings',
                installCommand: 'afea:install:settings',
                pluginClass: 'Afea\\Cms\\Settings\\Filament\\SettingsPlugin',
            ),
            Module::make(
                id: 'users',
                label: 'User management',
                composerName: 'afea/filament-users',
                installCommand: 'afea:install:users',
                pluginClass: 'Afea\\Cms\\Users\\Filament\\UsersPlugin',
            ),
            Module::make(
                id: 'activity-log',
                label: 'Activity log',
                composerName: 'afea/filament-activity-log',
                installCommand: 'afea:install:activity-log',
                pluginClass: 'Afea\\Cms\\ActivityLog\\Filament\\ActivityLogPlugin',
            ),
        ];
    }

    public static function find(string $id): ?Module
    {
        foreach (self::all() as $module) {
            if ($module->id === $id) {
                return $module;
            }
        }

        return null;
    }

    /**
     * @return array<string, string> id => label
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::all() as $module) {
            $options[$module->id] = $module->label;
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public static function defaultSelection(): array
    {
        return collect(self::all())
            ->filter(fn (Module $m): bool => $m->selectedByDefault)
            ->pluck('id')
            ->all();
    }
}
