<?php

declare(strict_types=1);

namespace Afea\Cms\Starter;

use Afea\Cms\Starter\Console\Commands\InstallCommand;
use Illuminate\Support\ServiceProvider;

final class AfeaFilamentCmsStarterServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
            ]);
        }
    }
}
