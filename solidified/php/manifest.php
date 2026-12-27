<?php

/**
 * Resolve the hashed SPA asset filenames from Vite's build manifest.
 *
 * Returns ['js' => '/view/.../app-<hash>.js', 'css' => ['/view/.../app-<hash>.css', ...],
 *          'preload' => ['/view/.../app-<name>-<hash>.js', ...]].
 * Falls back to the unhashed names if the manifest is missing (older build).
 */
function solidified_assets(): array
{
    static $assets = null;
    if ($assets !== null) {
        return $assets;
    }

    $base = '/view/theme/solidified/assets';
    $assets = [
        'js'  => $base . '/app.js',
        'css' => [$base . '/app.css'],
        'preload' => [],
    ];

    $manifest_path = PROJECT_BASE . '/view/theme/solidified/assets/.vite/manifest.json';
    if (!is_readable($manifest_path)) {
        return $assets;
    }

    $manifest = json_decode(file_get_contents($manifest_path), true);
    if (!is_array($manifest)) {
        return $assets;
    }

    // Only the entry's own stylesheets. The other .css entries belong to lazy
    // chunks (Leaflet, KaTeX, PhotoSwipe); Vite loads those with their chunk.
    foreach ($manifest as $key => $entry) {
        if (empty($entry['isEntry']) || empty($entry['file'])) {
            continue;
        }
        $assets['js'] = $base . '/' . $entry['file'];
        if (!empty($entry['css'])) {
            $assets['css'] = array_map(fn($f) => $base . '/' . $f, $entry['css']);
        }

        // Everything the entry imports statically, so the browser fetches it
        // all at once instead of finding it one import level at a time.
        $seen = [$key => true];
        $queue = $entry['imports'] ?? [];
        while ($queue) {
            $k = array_shift($queue);
            if (isset($seen[$k]) || empty($manifest[$k]['file'])) {
                continue;
            }
            $seen[$k] = true;
            $assets['preload'][] = $base . '/' . $manifest[$k]['file'];
            array_push($queue, ...($manifest[$k]['imports'] ?? []));
        }
        break;
    }

    return $assets;
}
