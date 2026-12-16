<?php

// Offline CLI only. The caller pauses writers and creates the MySQL dump first.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
umask(0077);
const BLOCK_SIZE = 1048576;

function checkBackup(bool $ok, string $reason): void
{
    if (! $ok) {
        throw new RuntimeException($reason);
    }
}

function writeBlock($stream, string $bytes): void
{
    checkBackup(fwrite($stream, $bytes) === strlen($bytes), 'Short write');
}

function packSnapshot(string $sql, string $photos, string $zipPath): void
{
    checkBackup(is_file($sql) && filesize($sql) > 0 && is_dir($photos) && ! is_link($photos), 'Missing SQL or private storage');
    $zip = new ZipArchive;
    checkBackup($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::EXCL) === true, 'Cannot create archive');
    checkBackup($zip->addFile($sql, 'database.sql') && $zip->addEmptyDir('private'), 'Cannot add database');
    $base = realpath($photos);
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($files as $file) {
        checkBackup(! $file->isLink(), 'Symlinks are not supported');
        if ($file->isDir()) {
            continue;
        }
        $name = 'private/'.str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
        checkBackup($file->isFile() && $zip->addFile($file->getPathname(), $name), 'Cannot add private file');
    }
    checkBackup($zip->close(), 'Cannot finish archive');
}

function transformSnapshot(string $source, string $destination, string $key, bool $encrypt): void
{
    $input = fopen($source, 'rb');
    $output = fopen($destination, 'xb');
    checkBackup($input !== false && $output !== false, 'Cannot open stream');
    try {
        if ($encrypt) {
            [$state,$header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
            writeBlock($output, $header);
        } else {
            $header = fread($input, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $key);
        }
        $remaining = filesize($source) - ftell($input);
        $size = BLOCK_SIZE + ($encrypt ? 0 : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES);
        checkBackup($remaining > 0, 'Empty archive');
        while ($remaining > 0) {
            $length = min($size, $remaining);
            $block = fread($input, $length);
            checkBackup(is_string($block) && strlen($block) === $length, 'Short read');
            $remaining -= $length;
            $tag = $remaining === 0 ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
            if ($encrypt) {
                writeBlock($output, sodium_crypto_secretstream_xchacha20poly1305_push($state, $block, 'FIT90-v1', $tag));
            } else {
                $decoded = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $block, 'FIT90-v1');
                checkBackup($decoded !== false && $decoded[1] === $tag, 'Invalid key or damaged archive');
                writeBlock($output, $decoded[0]);
            }
        }
        checkBackup(fflush($output), 'Cannot flush output');
    } finally {
        fclose($input);
        fclose($output);
    }
}

function runSnapshot(array $args): void
{
    $encrypt = ($args[1] ?? '') === 'pack';
    checkBackup(($encrypt && count($args) === 5) || (($args[1] ?? '') === 'unpack' && count($args) === 4), 'Usage: pack SQL PRIVATE NEW_DIR | unpack SNAPSHOT NEW_DIR');
    $key = getenv('FIT90_BACKUP_KEY');
    checkBackup(is_string($key) && preg_match('/^[a-f0-9]{64}$/iD', $key) === 1, 'FIT90_BACKUP_KEY must be 32 random bytes in hex');
    $key = hex2bin($key);
    $dir = end($args);
    $parent = realpath(dirname($dir));
    checkBackup($parent !== false && ! is_dir($dir) && ! file_exists($dir), 'Use a new directory under an existing protected folder');
    foreach ([dirname(__DIR__), ...($encrypt ? [$args[3]] : [])] as $root) {
        $prefix = strtolower(realpath($root).DIRECTORY_SEPARATOR);
        checkBackup(! str_starts_with(strtolower($parent.DIRECTORY_SEPARATOR), $prefix), 'Destination must be outside project and source');
    }
    checkBackup(mkdir($dir, 0700), 'Cannot create output');
    $temp = $dir.'/stage.zip';
    try {
        if ($encrypt) {
            packSnapshot($args[2], $args[3], $temp);
            transformSnapshot($temp, $dir.'/snapshot.part', $key, true);
            checkBackup(rename($dir.'/snapshot.part', $dir.'/fit90.enc'), 'Cannot finalize snapshot');
        } else {
            transformSnapshot($args[2], $temp, $key, false);
            $zip = new ZipArchive;
            checkBackup($zip->open($temp, ZipArchive::CHECKCONS) === true, 'Invalid ZIP');
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                checkBackup($name === 'database.sql' || (str_starts_with($name, 'private/') && ! str_contains($name, '\\') && ! str_contains($name, ':') && ! in_array('..', explode('/', $name), true)), 'Invalid path');
            }
            checkBackup($zip->extractTo($dir) && $zip->close() && is_file($dir.'/database.sql') && is_dir($dir.'/private'), 'Incomplete restore');
        }
    } finally {
        sodium_memzero($key);
        foreach ([$temp, $dir.'/snapshot.part'] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}

try {
    runSnapshot($argv);
    echo "OK\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}
