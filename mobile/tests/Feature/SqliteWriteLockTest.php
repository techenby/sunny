<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $this->path = tempnam(sys_get_temp_dir(), 'sunny-lock-').'.sqlite';
    touch($this->path);

    config(['database.connections.sqlite_file' => [...config('database.connections.sqlite'), 'database' => $this->path]]);

    DB::connection('sqlite_file')->statement('create table items (id integer primary key, parent_id integer)');
    DB::connection('sqlite_file')->table('items')->insert(['id' => 1, 'parent_id' => null]);
});

afterEach(function () {
    DB::purge('sqlite_file');

    foreach (['', '-wal', '-shm', '.locked'] as $suffix) {
        @unlink($this->path.$suffix);
    }
});

it('waits for a write on another connection instead of failing', function () {
    $marker = $this->path.'.locked';
    $other = Process::start([PHP_BINARY, '-r', <<<'PHP'
        [$path, $marker] = array_slice($argv, 1);
        $pdo = new PDO("sqlite:$path");
        $pdo->exec('begin immediate');
        $pdo->exec('update items set parent_id = 2 where id = 1');
        touch($marker);
        usleep(1_000_000);
        $pdo->exec('commit');
        PHP, $this->path, $marker]);

    $deadline = microtime(true) + 5;
    while (! file_exists($marker) && microtime(true) < $deadline) {
        usleep(10_000);
    }

    DB::connection('sqlite_file')->transaction(function () {
        $parent = DB::connection('sqlite_file')->table('items')->where('id', 1)->value('parent_id');
        DB::connection('sqlite_file')->table('items')->where('id', 1)->update(['parent_id' => $parent + 1]);
    });

    expect($other->wait()->successful())->toBeTrue()
        ->and(DB::connection('sqlite_file')->table('items')->where('id', 1)->value('parent_id'))->toBe(3);
});
