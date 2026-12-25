<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Encryption\Encrypter;

/*
 * Checks the APP_KEY really used by the application, whatever its source
 * (.env file, container environment or cached configuration).
 *
 * Exit code: 0 = valid, 10 = missing, 11 = publicly known, 12 = malformed.
 */

const VALID = 0;
const MISSING = 10;
const PUBLISHED = 11;
const MALFORMED = 12;

// SHA-256 of the key published in .env.example up to version 2026.12.14
const PUBLISHED_KEY_HASH = '193990ea6e12db60a86f6c4b6bda576752627ce0cea6a76ddb44433758e021c7';

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$current = (string) config('app.key');

if ($current === '') {
    exit(MISSING);
}

// The previous keys still decrypt cookies: they must not be public either
foreach ([$current, ...array_filter((array) config('app.previous_keys'))] as $key) {
    $key = str_starts_with($key, 'base64:') ? (string) base64_decode(substr($key, 7)) : $key;

    if (hash('sha256', $key) === PUBLISHED_KEY_HASH) {
        exit(PUBLISHED);
    }

    if (! Encrypter::supported($key, config('app.cipher'))) {
        exit(MALFORMED);
    }
}

exit(VALID);
