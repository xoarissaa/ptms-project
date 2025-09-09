<?php
// ---- .env loader + helpers ----
if (!function_exists('env_load')) {
    function env_load(string $path): void {
        if (!is_file($path)) return;
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            [$k, $v] = array_pad(explode('=', $line, 2), 2, '');
            $k = trim($k); $v = trim($v);
            $_ENV[$k] = $v;
            putenv("$k=$v");
        }
    }
}

if (!function_exists('env')) {
    function env(string $key, $default = null) {
        return $_ENV[$key] ?? getenv($key) ?? $default;
    }
}

// Load project .env from repo root
env_load(dirname(__DIR__, 2) . '/.env');

// ---- Config helpers (your “settings”) ----
if (!function_exists('cfg_due_soon_days')) {
    function cfg_due_soon_days(): int {
        $v = (int) env('DUE_SOON_DAYS', 30);
        return $v > 0 ? $v : 30;
    }
}

if (!function_exists('cfg_reminder_time')) {
    function cfg_reminder_time(): string {
        return (string) env('REMINDER_TIME', '09:00');
    }
}
