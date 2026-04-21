<?php

declare(strict_types=1);

namespace Afea\Cms\Starter\Modules;

/**
 * Descriptor for a single installable CMS module. The starter uses this to
 * drive the interactive installer and the `AdminPanelProvider` patcher.
 *
 * Each entry is kept self-contained — adding a new first-party module means
 * adding exactly one Module::make(...) to ModuleRegistry.
 */
final class Module
{
    /**
     * @param  array<int, string>  $installOptions  Extra CLI options passed through to the module's install command (e.g. `--routing=resource`)
     */
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly string $composerName,
        public readonly string $installCommand,
        public readonly string $pluginClass,
        public readonly bool $hasRouting = false,
        public readonly bool $selectedByDefault = true,
        public readonly array $installOptions = [],
    ) {}

    public static function make(
        string $id,
        string $label,
        string $composerName,
        string $installCommand,
        string $pluginClass,
        bool $hasRouting = false,
        bool $selectedByDefault = true,
    ): self {
        return new self(
            id: $id,
            label: $label,
            composerName: $composerName,
            installCommand: $installCommand,
            pluginClass: $pluginClass,
            hasRouting: $hasRouting,
            selectedByDefault: $selectedByDefault,
        );
    }
}
