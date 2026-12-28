<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

final class ProjectExtensionServiceProvider extends ServiceProvider
{
    public function __construct($app, private readonly ?string $projectRoot = null)
    {
        parent::__construct($app);
    }

    public function register(): void
    {
        $configPath = $this->projectPath('config/project.php');

        if (is_file($configPath)) {
            $this->mergeConfigFrom($configPath, 'project');
        }
    }

    public function boot(): void
    {
        $routesPath = $this->projectPath('routes/project.php');
        if (is_file($routesPath)) {
            $this->loadRoutesFrom($routesPath);
        }

        $migrationsPath = $this->projectPath('database/project-migrations');
        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }

        $theme = (string) config('project.theme', 'default');
        if (preg_match('/\A[a-zA-Z0-9_-]+\z/', $theme) !== 1) {
            // An invalid project theme must not prevent Laravel from booting.
            // ThemeViewResolver will use the matching core cms.* template.
            return;
        }

        $themePath = $this->projectPath('resources/themes/'.$theme);
        if (is_dir($themePath)) {
            $this->loadViewsFrom($themePath, 'theme');
        }
    }

    private function projectPath(string $relative): string
    {
        return rtrim($this->projectRoot ?? base_path(), DIRECTORY_SEPARATOR).'/'.$relative;
    }
}
