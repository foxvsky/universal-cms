<?php

use App\Cms\Core\CoreManifest;

function coreFixture(): string
{
    $root = sys_get_temp_dir().'/cms-core-manifest-'.bin2hex(random_bytes(6));
    mkdir($root.'/app/Cms', 0777, true);
    mkdir($root.'/routes', 0777, true);
    mkdir($root.'/config', 0777, true);
    mkdir($root.'/bootstrap', 0777, true);
    mkdir($root.'/public', 0777, true);
    mkdir($root.'/project', 0777, true);
    file_put_contents($root.'/app/Cms/Core.php', '<?php return 1;');
    file_put_contents($root.'/routes/web.php', '<?php return 4;');
    file_put_contents($root.'/routes/console.php', '<?php return 5;');
    file_put_contents($root.'/config/cms.php', '<?php return 6;');
    file_put_contents($root.'/bootstrap/app.php', '<?php return 7;');
    file_put_contents($root.'/public/favicon.svg', '<svg/>');
    file_put_contents($root.'/routes/project.php', '<?php return 2;');
    file_put_contents($root.'/config/project.php', '<?php return 8;');
    file_put_contents($root.'/project/site.php', '<?php return 3;');

    return $root;
}

it('generates and verifies a clean manifest on first run', function () {
    $root = coreFixture();
    $service = new CoreManifest($root);
    $manifest = $service->generate('0.5-RC1', str_repeat('a', 40));

    expect($manifest['core_version'])->toBe('0.5-RC1')
        ->and($manifest['release_commit'])->toBe(str_repeat('a', 40))
        ->and($manifest['checksums'])->toHaveKey('app/Cms/Core.php')
        ->and($manifest['checksums'])->toHaveKey('public/favicon.svg')
        ->and($service->verify())->toMatchArray(['modified' => [], 'missing' => [], 'unexpected' => [], 'errors' => []]);
});

it('replaces stale protected paths with the current core path list', function () {
    $root = coreFixture();
    file_put_contents($root.'/routes/web.php', '<?php return 4;');
    file_put_contents($root.'/routes/console.php', '<?php return 5;');
    file_put_contents($root.'/config/cms.php', '<?php return 6;');
    file_put_contents($root.'/bootstrap/app.php', '<?php return 7;');
    file_put_contents($root.'/bootstrap/providers.php', '<?php return 8;');
    mkdir($root.'/app/Providers', 0777, true);
    file_put_contents($root.'/app/Providers/AppServiceProvider.php', '<?php return 9;');
    file_put_contents($root.'/core-manifest.json', json_encode(['protected_paths' => ['routes/project.php']]));

    $manifest = (new CoreManifest($root))->generate('0.5-RC1', str_repeat('a', 40));

    expect($manifest['protected_paths'])->toContain('app/Providers', 'bootstrap/providers.php', 'bootstrap/app.php')
        ->and($manifest['protected_paths'])->not->toContain('routes/project.php')
        ->and($manifest['checksums'])->toHaveKey('routes/web.php')
        ->and($manifest['checksums'])->toHaveKey('routes/console.php')
        ->and($manifest['checksums'])->toHaveKey('config/cms.php')
        ->and($manifest['checksums'])->toHaveKey('bootstrap/providers.php')
        ->and($manifest['checksums'])->not->toHaveKey('routes/project.php');
});

it('protects the exact core route, config and bootstrap files while leaving project files editable', function () {
    $root = coreFixture();
    $paths = ['routes/web.php', 'routes/console.php', 'config/cms.php', 'bootstrap/app.php'];
    $manifestPath = $root.'/core-manifest.json';
    file_put_contents($manifestPath, json_encode(['protected_paths' => $paths]));

    $service = new CoreManifest($root);
    $manifest = $service->generate('0.5-RC1', str_repeat('e', 40));
    file_put_contents($root.'/routes/web.php', '<?php return 40;');
    file_put_contents($root.'/routes/console.php', '<?php return 50;');
    file_put_contents($root.'/config/cms.php', '<?php return 60;');
    file_put_contents($root.'/bootstrap/app.php', '<?php return 70;');
    file_put_contents($root.'/routes/project.php', '<?php return 20;');
    file_put_contents($root.'/config/project.php', '<?php return 80;');

    expect($manifest['checksums'])->toHaveKey('routes/web.php')
        ->and($manifest['checksums'])->toHaveKey('routes/console.php')
        ->and($manifest['checksums'])->toHaveKey('config/cms.php')
        ->and($manifest['checksums'])->toHaveKey('bootstrap/app.php')
        ->and($manifest['checksums'])->not->toHaveKey('routes/project.php')
        ->and($manifest['checksums'])->not->toHaveKey('config/project.php')
        ->and($service->verify()['modified'])->toBe(['bootstrap/app.php', 'config/cms.php', 'routes/console.php', 'routes/web.php']);
});

it('reports intentional protected core drift without modifying files', function () {
    $root = coreFixture();
    $service = new CoreManifest($root);
    $service->generate('0.5-RC1', str_repeat('b', 40));
    file_put_contents($root.'/app/Cms/Core.php', '<?php return 9;');

    expect($service->verify()['modified'])->toContain('app/Cms/Core.php');
});

it('keeps project-owned and registration paths editable', function () {
    $root = coreFixture();
    $service = new CoreManifest($root);
    $manifest = $service->generate('0.5-RC1', str_repeat('c', 40));
    file_put_contents($root.'/routes/project.php', '<?php return 8;');
    file_put_contents($root.'/project/site.php', '<?php return 7;');

    expect($manifest['checksums'])->not->toHaveKey('routes/project.php')
        ->and($manifest['checksums'])->not->toHaveKey('project/site.php')
        ->and($service->verify()['modified'])->toBe([])
        ->and($service->verify()['unexpected'])->toBe([]);
});

it('rejects traversal, absolute and symlink paths from an untrusted manifest', function () {
    $root = coreFixture();
    $service = new CoreManifest($root);
    $service->generate('0.5-RC1', str_repeat('d', 40));
    $manifestPath = $root.'/core-manifest.json';
    $manifest = json_decode(file_get_contents($manifestPath), true);
    $manifest['protected_paths'] = ['../outside'];
    file_put_contents($manifestPath, json_encode($manifest));
    expect($service->verify()['errors'])->not->toBeEmpty();

    $manifest['protected_paths'] = ['/etc/passwd'];
    file_put_contents($manifestPath, json_encode($manifest));
    expect($service->verify()['errors'])->not->toBeEmpty();

    symlink($root.'/app/Cms/Core.php', $root.'/app/Cms/Link.php');
    $manifest['protected_paths'] = ['app/Cms/Link.php'];
    file_put_contents($manifestPath, json_encode($manifest));
    expect($service->verify()['errors'])->not->toBeEmpty();
});

it('rejects manifest generation outside local or testing mode', function () {
    app()->detectEnvironment(fn () => 'production');
    expect(fn () => (new CoreManifest(coreFixture()))->generate())->toThrow(RuntimeException::class);
});
