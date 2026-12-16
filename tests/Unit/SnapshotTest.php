<?php

namespace Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class SnapshotTest extends TestCase
{
    public function test_round_trip_integrity_and_existing_target_protection(): void
    {
        $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fit90-'.Str::uuid();
        $fs = new Filesystem;
        $this->assertTrue(mkdir($dir, 0700));
        try {
            mkdir($dir.'/private', 0700);
            file_put_contents($dir.'/input.sql', 'SELECT 1;');
            file_put_contents($dir.'/private/blob', random_bytes(1100000));
            $key = bin2hex(random_bytes(32));
            $run = fn (string ...$args) => (new Process([PHP_BINARY, dirname(__DIR__, 2).'/tools/snapshot.php', ...$args], $dir, ['FIT90_BACKUP_KEY' => $key]))->run();
            $this->assertSame(0, $run('pack', 'input.sql', 'private', 'archive'));
            $this->assertSame(0, $run('unpack', 'archive/fit90.enc', 'restore'));
            $this->assertSame('SELECT 1;', file_get_contents($dir.'/restore/database.sql'));
            $this->assertSame(hash_file('sha256', $dir.'/private/blob'), hash_file('sha256', $dir.'/restore/private/blob'));
            $this->assertSame(1, $run('unpack', 'archive/fit90.enc', 'restore'));
            $archive = file_get_contents($dir.'/archive/fit90.enc');
            file_put_contents($dir.'/truncated', substr($archive, 0, -1));
            $this->assertSame(1, $run('unpack', 'truncated', 'rejected'));
            $this->assertSame(['.', '..'], scandir($dir.'/rejected'));
        } finally {
            $fs->deleteDirectory($dir);
        }
    }
}
