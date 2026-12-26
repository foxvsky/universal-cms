<?php

it('assigns every concrete resource a sidebar group and icon', function () {
    $allowedGroups = ['Nội dung', 'Thư viện', 'Giao diện', 'Marketing', 'Hệ thống'];
    $files = glob(app_path('Filament/Resources/*.php'));
    $checked = 0;
    foreach ($files as $file) {
        $name = basename($file, '.php');
        if ($name === 'ContentBaseResource') {
            continue;
        }
        $class = 'App\\Filament\\Resources\\' . $name;
        if (! class_exists($class)) {
            continue;
        }
        $reflection = new ReflectionClass($class);
        if ($reflection->isAbstract()) {
            continue;
        }
        $groupProperty = $reflection->getProperty('navigationGroup');
        $iconProperty = $reflection->getProperty('navigationIcon');
        $group = $groupProperty->getValue();
        $icon = $iconProperty->getValue();
        expect($group)->toBeIn($allowedGroups, $class . ' has unexpected group: ' . var_export($group, true))
            ->and($icon)->not->toBeEmpty($class . ' is missing a navigation icon');
        $checked++;
    }
    expect($checked)->toBeGreaterThan(15);
});

it('defines ordered panel navigation groups without group icons', function () {
    // Filament 4 forbids group icons when items have icons (sidebar/group.blade.php throws).
    $panel = \Filament\Facades\Filament::getPanel('admin');
    $labels = [];
    foreach ($panel->getNavigationGroups() as $group) {
        $labels[] = (string) $group->getLabel();
        expect($group->getIcon())->toBeEmpty();
    }
    expect($labels)->toBe(['Nội dung', 'Thư viện', 'Giao diện', 'Marketing', 'Hệ thống']);
});
