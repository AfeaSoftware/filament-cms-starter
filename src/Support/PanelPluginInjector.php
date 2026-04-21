<?php

declare(strict_types=1);

namespace Afea\Cms\Starter\Support;

use Afea\Cms\Core\Support\PanelPluginInjector as CorePanelPluginInjector;
use Afea\Cms\Starter\Modules\Module;

/**
 * Starter-level adapter around the core's {@see CorePanelPluginInjector}.
 * Maps the starter's Module DTOs to plugin FQN strings and preserves the
 * module-id report shape the interactive installer shows the user.
 */
final class PanelPluginInjector
{
    /**
     * @param  array<int, Module>  $modules
     * @return array{injected: array<int, string>, skipped: array<int, string>}
     */
    public static function inject(string $panelFilePath, array $modules): array
    {
        $classes = array_map(fn (Module $m): string => $m->pluginClass, $modules);

        $result = CorePanelPluginInjector::inject($panelFilePath, $classes);

        $classToId = [];
        foreach ($modules as $module) {
            $classToId[ltrim($module->pluginClass, '\\')] = $module->id;
        }

        return [
            'injected' => array_values(array_map(
                fn (string $class): string => $classToId[$class] ?? $class,
                $result['injected']
            )),
            'skipped' => array_values(array_map(
                fn (string $class): string => $classToId[$class] ?? $class,
                $result['skipped']
            )),
        ];
    }
}
