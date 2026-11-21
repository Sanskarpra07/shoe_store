<?php
/**
 * --------------------------------------------------------------------------
 * ENVIRONMENT LOADER
 * --------------------------------------------------------------------------
 * Loads a git-ignored .env file from the project root when present. Real
 * environment variables (set by the hosting panel) always take precedence.
 * This file is required by db.php, so every page gets the same config.
 * --------------------------------------------------------------------------
 */

if (!function_exists('mf_load_dotenv')) {
    function mf_load_dotenv($path) {
        if (!is_readable($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (strpos($line, '=') === false) {
                continue;
            }
            [$name, $value] = explode('=', $line, 2);
            $name  = trim($name);
            $value = trim($value);

            // Never override a value already provided by the environment.
            if ($name === '' || getenv($name) !== false) {
                continue;
            }

            // Allow simple quoted values in .env files.
            if (strlen($value) >= 2 && (($value[0] === '"' && substr($value, -1) === '"')
                || ($value[0] === "'" && substr($value, -1) === "'"))) {
                $value = substr($value, 1, -1);
            }

            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
        }
    }
}

mf_load_dotenv(dirname(__DIR__) . '/.env');
