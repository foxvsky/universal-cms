<?php

use App\Cms\Core\CoreManifest;
use App\Providers\ProjectExtensionServiceProvider;

it('loads project config, routes, migrations and theme views from project paths', function () {
    $root = sys_get_temp_dir().'/cms-project-extension-'.bin2hex(random_bytes(6));
    mkdir($root.'/config', 0777, true);
    mkdir($root.'/routes', 0777, true);
    mkdir($root.'/database/project-migrations', 0777, true);
    mkdir($root.'/resources/themes/demo', 0777, true);

    file_put_contents($root.'/config/project.php', "<?php return ['theme' => 'demo', 'label' => 'Project demo'];");
    file_put_contents($root.'/routes/project.php', "<?php \\Illuminate\\Support\\Facades\\Route::get('/api/project-extension-demo', fn () => view('theme::demo'))->name('project.demo');");
    file_put_contents($root.'/database/project-migrations/2026_01_01_000000_project_demo.php', '<?php return new class extends \\Illuminate\\Database\\Migrations\\Migration { public function up(): void {} public function down(): void {} };');
    file_put_contents($root.'/resources/themes/demo/demo.blade.php', '<h1>{{ config("project.label") }}</h1>');

    $corePaths = [base_path('app/Providers/AppServiceProvider.php'), base_path('bootstrap/providers.php'), base_path('bootstrap/app.php')];
    $coreHashes = array_map('hash_file', array_fill(0, count($corePaths), 'sha256'), $corePaths);
    $provider = new ProjectExtensionServiceProvider(app(), $root);
    $provider->register();
    $provider->boot();

    expect(require base_path('bootstrap/providers.php'))->toContain(ProjectExtensionServiceProvider::class);

    $this->get('/api/project-extension-demo')
        ->assertOk()
        ->assertSee('<h1>Project demo</h1>', false);

    expect(config('project.label'))->toBe('Project demo')
        ->and(app('migrator')->paths())->toContain($root.'/database/project-migrations')
        ->and(array_map('hash_file', array_fill(0, count($corePaths), 'sha256'), $corePaths))->toBe($coreHashes);
});

it('protects the core provider directory and provider bootstrap configuration by default', function () {
    $root = sys_get_temp_dir().'/cms-project-extension-manifest-'.bin2hex(random_bytes(6));
    mkdir($root.'/app/Providers', 0777, true);
    mkdir($root.'/bootstrap', 0777, true);
    file_put_contents($root.'/app/Providers/AppServiceProvider.php', '<?php');
    file_put_contents($root.'/app/Providers/ProjectExtensionServiceProvider.php', '<?php');
    file_put_contents($root.'/bootstrap/providers.php', '<?php');

    $manifest = (new CoreManifest($root))->generate('0.5-RC1', str_repeat('f', 40));

    expect($manifest['checksums'])->toHaveKey('app/Providers/AppServiceProvider.php')
        ->and($manifest['checksums'])->toHaveKey('app/Providers/ProjectExtensionServiceProvider.php')
        ->and($manifest['checksums'])->toHaveKey('bootstrap/providers.php');
});
