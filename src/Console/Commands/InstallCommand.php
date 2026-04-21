<?php

declare(strict_types=1);

namespace Afea\Cms\Starter\Console\Commands;

use Afea\Cms\Starter\Modules\Module;
use Afea\Cms\Starter\Modules\ModuleRegistry;
use Afea\Cms\Starter\Support\PanelPluginInjector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\intro;
use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\note;
use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;
use function Laravel\Prompts\warning;

/**
 * One-shot, idempotent installer that orchestrates every Afea CMS module.
 *
 * Flow:
 *   1. Ask which Filament panel provider to patch.
 *   2. Ask which modules to install (checkbox multiselect).
 *   3. For routing-aware modules, ask strategy + prefix.
 *   4. Ask media disk default.
 *   5. Run `afea:install:core` then each selected module's installer in order,
 *      passing strategy/prefix through when relevant.
 *   6. Patch the panel provider so selected plugins are registered.
 *   7. Optionally scaffold an admin user via `make:filament-user`.
 *
 * Re-running is safe: module installers already skip existing config,
 * migrations respect `migrate`'s ledger, and the plugin patcher skips calls
 * already present in the panel file.
 */
final class InstallCommand extends Command
{
    protected $signature = 'afea:install
                            {--force : Overwrite existing configuration files}
                            {--no-migrate : Skip database migrations}
                            {--modules= : Comma-separated module ids; skip the module picker}
                            {--panel= : Path to the Filament panel provider file}';

    protected $description = 'Interactive installer for the Afea Filament CMS package ecosystem.';

    public function handle(): int
    {
        $this->welcome();

        $panelFile = $this->askPanelFile();
        $selected = $this->askModules();

        if ($selected === []) {
            warning('No modules selected. Nothing to do.');

            return self::SUCCESS;
        }

        $moduleOptions = $this->askPerModuleOptions($selected);
        $this->askMediaDisk();

        $this->runCoreInstaller();

        foreach ($selected as $module) {
            $this->runModuleInstaller($module, $moduleOptions[$module->id] ?? []);
        }

        if ($panelFile !== null) {
            $this->patchPanel($panelFile, $selected);
        }

        $this->maybeCreateAdminUser();

        $this->summary($selected);

        return self::SUCCESS;
    }

    private function welcome(): void
    {
        $this->renderBanner();

        intro('Welcome to the Afea Filament CMS installer.');

        note(<<<'TXT'
This will:
 • publish config + migrations for core and every module you select
 • register each module's Filament plugin on your admin panel
 • (optionally) create an admin user

You can safely re-run this command; existing files are kept unless --force is passed.
TXT);
    }

    private function renderBanner(): void
    {
        $banner = [
            '   █████╗ ███████╗███████╗ █████╗      ██████╗███╗   ███╗███████╗',
            '  ██╔══██╗██╔════╝██╔════╝██╔══██╗    ██╔════╝████╗ ████║██╔════╝',
            '  ███████║█████╗  █████╗  ███████║    ██║     ██╔████╔██║███████╗',
            '  ██╔══██║██╔══╝  ██╔══╝  ██╔══██║    ██║     ██║╚██╔╝██║╚════██║',
            '  ██║  ██║██║     ███████╗██║  ██║    ╚██████╗██║ ╚═╝ ██║███████║',
            '  ╚═╝  ╚═╝╚═╝     ╚══════╝╚═╝  ╚═╝     ╚═════╝╚═╝     ╚═╝╚══════╝',
        ];

        $this->newLine();
        foreach ($banner as $line) {
            $this->line('<fg=cyan;options=bold>'.$line.'</>');
        }
        $this->newLine();
        $this->line('  <fg=gray>Filament CMS package ecosystem · by Afea Yazılım</>');
        $this->newLine();
    }

    private function askPanelFile(): ?string
    {
        $provided = (string) ($this->option('panel') ?? '');

        $default = $provided !== '' ? $provided : $this->guessPanelProviderPath();

        $path = (string) text(
            label: 'Path to your Filament panel provider',
            default: $default,
            hint: 'Leave blank to skip automatic plugin registration.',
        );

        if ($path === '') {
            return null;
        }

        if (! file_exists($path)) {
            warning("Panel provider not found at {$path} — skipping automatic plugin registration.");

            return null;
        }

        return $path;
    }

    /**
     * @return array<int, Module>
     */
    private function askModules(): array
    {
        $provided = trim((string) $this->option('modules'));

        if ($provided !== '') {
            $ids = array_filter(array_map('trim', explode(',', $provided)));
        } else {
            $ids = multiselect(
                label: 'Which modules would you like to install?',
                options: ModuleRegistry::options(),
                default: ModuleRegistry::defaultSelection(),
                hint: 'Toggle with space. Select at least one.',
            );
        }

        $selected = [];

        foreach ($ids as $id) {
            $module = ModuleRegistry::find((string) $id);

            if ($module !== null) {
                $selected[] = $module;
            }
        }

        return $selected;
    }

    /**
     * @param  array<int, Module>  $modules
     * @return array<string, array<string, string>>
     */
    private function askPerModuleOptions(array $modules): array
    {
        $options = [];

        foreach ($modules as $module) {
            if (! $module->hasRouting) {
                continue;
            }

            $strategy = (string) select(
                label: "{$module->label} — routing strategy?",
                options: [
                    'slug' => 'slug — /{slug}',
                    'resource' => 'resource — /{prefix}/{slug}',
                    'localized' => 'localized — /{locale}/{prefix}/{slug}',
                ],
                default: 'resource',
            );

            $opts = ['routing' => $strategy];

            if (in_array($strategy, ['resource', 'localized'], true)) {
                $opts['prefix'] = (string) text(
                    label: "{$module->label} — URL prefix?",
                    default: $module->id === 'positions' ? 'careers' : $module->id,
                    required: true,
                );
            }

            $options[$module->id] = $opts;
        }

        return $options;
    }

    private function askMediaDisk(): void
    {
        $choice = (string) select(
            label: 'Default media disk?',
            options: [
                'public' => 'public — files are served from /storage',
                's3' => 's3 — you will wire credentials in .env',
                'local' => 'local — private; served via signed URLs',
            ],
            default: 'public',
        );

        // Stored to .env? For now just advise via note — we avoid silent
        // writes to .env files. The user can put these in .env themselves.
        note("Set AFEA_CMS_MEDIA_DISK={$choice} in your .env to apply the choice to every media-backed module.");
    }

    private function runCoreInstaller(): void
    {
        info('Installing core …');

        $this->call('afea:install:core', $this->coreFlags());
    }

    /**
     * @param  array<string, string>  $opts
     */
    private function runModuleInstaller(Module $module, array $opts): void
    {
        info("Installing {$module->label} …");

        $flags = $this->coreFlags();

        if (($opts['routing'] ?? null) !== null) {
            $flags['--routing'] = $opts['routing'];
        }

        if (($opts['prefix'] ?? null) !== null) {
            $flags['--prefix'] = $opts['prefix'];
        }

        $this->call($module->installCommand, $flags);
    }

    /**
     * @return array<string, bool|string>
     */
    private function coreFlags(): array
    {
        $flags = [];

        if ((bool) $this->option('force')) {
            $flags['--force'] = true;
        }

        if ((bool) $this->option('no-migrate')) {
            $flags['--no-migrate'] = true;
        }

        return $flags;
    }

    /**
     * @param  array<int, Module>  $modules
     */
    private function patchPanel(string $panelFile, array $modules): void
    {
        info('Registering plugins on your admin panel …');

        try {
            $result = PanelPluginInjector::inject($panelFile, $modules);
        } catch (\Throwable $e) {
            warning('Could not patch panel provider: '.$e->getMessage());

            return;
        }

        if ($result['injected'] !== []) {
            info('Added plugins: '.implode(', ', $result['injected']));
        }

        if ($result['skipped'] !== []) {
            note('Already present, skipped: '.implode(', ', $result['skipped']));
        }
    }

    private function maybeCreateAdminUser(): void
    {
        if (! confirm('Create an admin user now?', default: true)) {
            return;
        }

        $name = (string) text('Admin name', required: true);
        $email = (string) text('Admin e-mail', required: true);
        $pw = (string) password('Admin password', required: true);

        $commandName = 'make:filament-user';

        if (! $this->getApplication()?->has($commandName)) {
            warning("'{$commandName}' is not available. Install Filament first and re-run this step manually.");

            return;
        }

        $this->call($commandName, [
            '--name' => $name,
            '--email' => $email,
            '--password' => $pw,
        ]);
    }

    /**
     * @param  array<int, Module>  $selected
     */
    private function summary(array $selected): void
    {
        info('Installation complete.');

        $lines = ['Installed modules:'];

        foreach ($selected as $module) {
            $lines[] = '  ✓ '.$module->label.'  ('.$module->composerName.')';
        }

        note(implode("\n", $lines));
        note('Run `php artisan afea:install` again any time to add new modules — existing configuration is kept.');
    }

    private function guessPanelProviderPath(): string
    {
        $candidates = [
            app_path('Providers/Filament/AdminPanelProvider.php'),
            app_path('Providers/Filament/CmsPanelProvider.php'),
        ];

        foreach ($candidates as $candidate) {
            if (File::exists($candidate)) {
                return $candidate;
            }
        }

        return $candidates[0];
    }
}
