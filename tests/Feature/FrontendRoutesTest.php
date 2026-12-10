<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

// The Vue files build URLs with Wayfinder's generated route helpers, e.g. productRoutes.show.url(id).
// The helpers are generated from the named routes, and the Vue files aren't type-checked, so renaming or
// removing a route breaks those pages in the browser without failing the build or any other test.

/**
 * Every route name the frontend uses, from imports of '@/routes' and '@/routes/<group>'.
 *
 * @return list<string>
 */
function routeNamesUsedByFrontend(): array
{
    $generated = ['routes', 'actions', 'wayfinder'];
    $names = [];

    foreach (File::allFiles(resource_path('js')) as $file) {
        if (! in_array($file->getExtension(), ['vue', 'ts'], true)
            || in_array(explode(DIRECTORY_SEPARATOR, $file->getRelativePath())[0], $generated, true)) {
            continue;
        }

        $source = $file->getContents();

        // import { analytics, checkout as checkoutRoute } from '@/routes'; (either kind of quote)
        preg_match_all('~import\s*\{([^}]*)\}\s*from\s*[\'"]@/routes[\'"]~', $source, $imports);
        foreach ($imports[1] as $list) {
            foreach (explode(',', $list) as $name) {
                $name = trim((string) preg_replace('/\s+as\s+\w+$/', '', trim($name)));
                if ($name !== '') {
                    $names[] = $name;
                }
            }
        }

        // import productRoutes from '@/routes/products'; ... productRoutes.show.url(...)
        // Nested groups too: '@/routes/picking/items' is the picking.items.* routes.
        preg_match_all('~import\s+(\w+)\s+from\s*[\'"]@/routes/([\w/-]+)[\'"]~', $source, $groups, PREG_SET_ORDER);
        foreach ($groups as [, $alias, $group]) {
            preg_match_all('~\b'.preg_quote($alias, '~').'\.(\w+)~', $source, $actions);
            foreach ($actions[1] as $action) {
                $names[] = str_replace('/', '.', $group).".{$action}";
            }
        }
    }

    $names = array_values(array_unique($names));
    sort($names);

    return $names;
}

test('every route helper the frontend uses has a matching named route', function () {
    $names = routeNamesUsedByFrontend();

    expect($names)->toContain('products.index', 'products.show', 'cart.store', 'orders.store', 'checkout')
        ->and(array_values(array_filter($names, fn (string $name) => ! Route::has($name))))->toBe([]);
});
