<?php
/**
 * Lightweight .env loader for BLF Admin, API, and Secondary Panel.
 * Reads key=value pairs from __DIR__ . '/.env' once per request.
 */

if (!function_exists('blf_load_env')) {
    function blf_load_env($envPath = null) {
        static $loadedPaths = [];
        $path = $envPath ?: __DIR__ . '/.env';
        if (isset($loadedPaths[$path]) || !is_file($path) || !is_readable($path)) {
            return;
        }
        $loadedPaths[$path] = true;

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }

        if (!isset($GLOBALS['BLF_ENV']) || !is_array($GLOBALS['BLF_ENV'])) {
            $GLOBALS['BLF_ENV'] = [];
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || strpos($trimmed, '#') === 0 || strpos($trimmed, '=') === false) {
                continue;
            }
            list($key, $val) = explode('=', $trimmed, 2);
            $key = trim($key);
            $val = trim($val);

            $len = strlen($val);
            if ($len >= 2 && (($val[0] === '"' && $val[$len - 1] === '"') || ($val[0] === "'" && $val[$len - 1] === "'"))) {
                $val = substr($val, 1, -1);
            }

            $GLOBALS['BLF_ENV'][$key] = $val;
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
            }
            if (!array_key_exists($key, $_SERVER)) {
                $_SERVER[$key] = $val;
            }
            if (getenv($key) === false) {
                @putenv($key . '=' . $val);
            }
        }
    }
}

if (!function_exists('blf_env')) {
    function blf_env($key, $default = '') {
        blf_load_env();
        $val = getenv($key);
        if ($val !== false) {
            return $val;
        }
        if (isset($_ENV[$key])) {
            return $_ENV[$key];
        }
        if (isset($_SERVER[$key])) {
            return $_SERVER[$key];
        }
        if (isset($GLOBALS['BLF_ENV'][$key])) {
            return $GLOBALS['BLF_ENV'][$key];
        }
        return $default;
    }
}

blf_load_env();
