<?php

use Symfony\Component\Process\Process;

// Inspect a prepared runtime tree without loading Laravel or reading its environment.
if ($argc !== 3 || ! preg_match('/^[a-f0-9]{40}(?:[a-f0-9]{24})?$/', $argv[2])) {
    throw new RuntimeException('Usage: php check-release-artifact.php <release-directory> <approved-commit-sha>');
}

$root = realpath($argv[1]);
if ($root === false || ! is_dir($root) || is_link($argv[1])) {
    throw new RuntimeException('Release directory is unavailable or is a symlink.');
}

$allowed = ['app', 'artisan', 'bootstrap', 'composer.json', 'composer.lock', 'config', 'database', 'lang', 'package.json', 'package-lock.json', 'public', 'resources', 'routes', 'vendor'];
$required = ['app', 'artisan', 'bootstrap', 'composer.json', 'composer.lock', 'config', 'database', 'public', 'resources', 'routes', 'vendor'];
$entries = array_values(array_diff(scandir($root) ?: [], ['.', '..']));
foreach ($entries as $entry) {
    if (! in_array($entry, $allowed, true)) {
        throw new RuntimeException('Unexpected release-root entry: '.$entry);
    }
}
foreach ($required as $entry) {
    if (! file_exists($root.'/'.$entry)) {
        throw new RuntimeException('Missing runtime entry: '.$entry);
    }
}
if (! is_file($root.'/bootstrap/release-revision')
    || trim((string) file_get_contents($root.'/bootstrap/release-revision')) !== $argv[2]) {
    throw new RuntimeException('Release revision file differs from the approved source revision.');
}
foreach (['tests', 'node_modules', 'storage', '.env', '.git', 'public/hot', 'public/storage', 'bootstrap/cache/config.php'] as $forbidden) {
    if (file_exists($root.'/'.$forbidden) || is_link($root.'/'.$forbidden)) {
        throw new RuntimeException('Forbidden release entry: '.$forbidden);
    }
}

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$fileHashes = [];
foreach ($iterator as $file) {
    if ($file->isLink()) {
        throw new RuntimeException('Release contains a symlink: '.substr($file->getPathname(), strlen($root) + 1));
    }
    $name = $file->getFilename();
    if (in_array($name, ['.env', '.env.example', 'id_rsa', 'id_ed25519', 'credentials.json', 'fonts-manifest.dev.json'], true)
        || preg_match('/\.(?:pem|key|p12|pfx|pptx|dump|backup)$/i', $name)) {
        throw new RuntimeException('Release contains a prohibited file: '.substr($file->getPathname(), strlen($root) + 1));
    }
    if (str_starts_with($file->getPathname(), $root.'/public/build/')
        && preg_match('/\.(?:js|css)$/', $name)
        && preg_match('~@vite/client|__vite_ping|https?://(?:localhost|127\.0\.0\.1):5173~i', file_get_contents($file->getPathname()))) {
        throw new RuntimeException('Release contains a development asset reference: '.substr($file->getPathname(), strlen($root) + 1));
    }
    if ($file->isFile()) {
        $fileHashes[substr($file->getPathname(), strlen($root) + 1)] = hash_file('sha256', $file->getPathname());
    }
}

foreach (['composer.lock', 'package-lock.json'] as $lock) {
    if (! is_file($root.'/'.$lock)) {
        throw new RuntimeException('Missing dependency lock: '.$lock);
    }
}

// The existing asset checker validates every Vite manifest reference and rejects HMR URLs.
require dirname(__DIR__, 2).'/vendor/autoload.php';
$assetCheck = new Process([PHP_BINARY, __DIR__.'/check-vite-assets.php', $root]);
$assetCheck->run();
if (! $assetCheck->isSuccessful()) {
    throw new RuntimeException('Production asset validation failed: '.trim($assetCheck->getErrorOutput()));
}

$checksums = [];
foreach (['bootstrap/release-revision', 'composer.lock', 'package-lock.json', 'public/build/manifest.json', 'public/build/fonts-manifest.json'] as $path) {
    $checksums[$path] = hash_file('sha256', $root.'/'.$path);
}

ksort($fileHashes);
$treeHash = hash('sha256', json_encode($fileHashes, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
echo json_encode(['revision' => $argv[2], 'tree_sha256' => $treeHash, 'sha256' => $checksums], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL;
