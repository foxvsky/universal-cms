<?php

namespace App\Cms\Rendering;

use Illuminate\Support\Facades\View;

/** Resolves trusted project templates without allowing admin data to name views. */
final class ThemeViewResolver
{
    private const VIEWS = ['home', 'detail', 'catalog', 'term', 'search'];

    public function resolve(string $view): string
    {
        abort_unless(in_array($view, self::VIEWS, true), 500);

        $theme = (string) config('project.theme', 'default');
        if (preg_match('/\A[a-zA-Z0-9_-]+\z/', $theme) === 1) {
            $candidate = 'theme::'.$view;
            if (View::exists($candidate)) {
                return $candidate;
            }
        }

        return 'cms.'.$view;
    }
}
