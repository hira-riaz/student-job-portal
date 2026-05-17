<?php
// Simple file-based cache to avoid repeated DB queries
// Usage: $data = cache_get('key'); if (!$data) { ...query... cache_set('key', $data, 60); }

define('CACHE_DIR', __DIR__ . '/../uploads/cache/');

function cache_get(string $key): mixed {
    $file = CACHE_DIR . md5($key) . '.cache';
    if (!file_exists($file)) return null;
    $data = unserialize(file_get_contents($file));
    if ($data['expires'] < time()) { unlink($file); return null; }
    return $data['value'];
}

function cache_set(string $key, mixed $value, int $ttl = 60): void {
    if (!is_dir(CACHE_DIR)) mkdir(CACHE_DIR, 0755, true);
    file_put_contents(
        CACHE_DIR . md5($key) . '.cache',
        serialize(['value' => $value, 'expires' => time() + $ttl])
    );
}
