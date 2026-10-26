<?php

/*
 * Points every package archive in composer.lock at the Packagist mirror (Nexus).
 *
 * composer.lock holds a direct codeload.github.com URL for each package, and composer downloads from it
 * even with a mirror configured; the production server cannot reach GitHub. Nexus serves the same
 * archives as <mirror>/<vendor>/<package>/<version>/<vendor>-<package>-<version>.zip.
 * Only the copy of the lock file inside the image build is changed.
 *
 * Usage: php lock-to-mirror.php composer.lock https://nexus…/composer-proxy/
 */

[, $lockPath, $mirror] = $argv + [null, 'composer.lock', ''];

if ($mirror === '') {
    exit(0);
}

$mirror = rtrim($mirror, '/');
$lock = json_decode((string) file_get_contents($lockPath), true, flags: JSON_THROW_ON_ERROR);

foreach (['packages', 'packages-dev'] as $section) {
    foreach ($lock[$section] ?? [] as $index => $package) {
        if (! isset($package['dist'])) {
            continue;
        }

        $version = $package['version'];
        $lock[$section][$index]['dist'] = [
            'type' => 'zip',
            'url' => "{$mirror}/{$package['name']}/{$version}/".str_replace('/', '-', $package['name'])."-{$version}.zip",
            'reference' => $package['dist']['reference'] ?? null,
            'shasum' => '',
        ];
    }
}

file_put_contents($lockPath, json_encode($lock, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
