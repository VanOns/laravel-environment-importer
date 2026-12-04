<?php

use VanOns\LaravelEnvironmentImporter\Processors\Database\FixMariadbMysqlUuidColumnType;

it('applies when source is mariadb and target is mysql', function () {
    $processor = new FixMariadbMysqlUuidColumnType('/tmp/dump.sql', [
        'source_db_type' => 'mariadb',
        'target_db_type' => 'mysql',
    ]);

    expect($processor->applies())->toBeTrue();
});

it('does not apply when source is not mariadb', function () {
    $processor = new FixMariadbMysqlUuidColumnType('/tmp/dump.sql', [
        'source_db_type' => 'mysql',
        'target_db_type' => 'mysql',
    ]);

    expect($processor->applies())->toBeFalse();
});

it('does not apply when target is not mysql', function () {
    $processor = new FixMariadbMysqlUuidColumnType('/tmp/dump.sql', [
        'source_db_type' => 'mariadb',
        'target_db_type' => 'mariadb',
    ]);

    expect($processor->applies())->toBeFalse();
});

it('does not apply when source and target db types are unknown', function () {
    $processor = new FixMariadbMysqlUuidColumnType('/tmp/dump.sql');

    expect($processor->applies())->toBeFalse();
});

it('replaces a uuid column type with char(36)', function () {
    $dumpFile = tempnam(sys_get_temp_dir(), 'dump_');
    file_put_contents($dumpFile, "  `id` uuid NOT NULL,\n");

    $processor = new FixMariadbMysqlUuidColumnType($dumpFile);
    $processor->process();

    expect(file_get_contents($dumpFile))->toBe("  `id` char(36) NOT NULL,\n");

    unlink($dumpFile);
});

it('does not modify a column named uuid with another type', function () {
    $dumpFile = tempnam(sys_get_temp_dir(), 'dump_');
    $original = "  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,\n";
    file_put_contents($dumpFile, $original);

    $processor = new FixMariadbMysqlUuidColumnType($dumpFile);
    $processor->process();

    expect(file_get_contents($dumpFile))->toBe($original);

    unlink($dumpFile);
});

it('does not modify uuid values in insert statements', function () {
    $dumpFile = tempnam(sys_get_temp_dir(), 'dump_');
    $original = "INSERT INTO `redirects` VALUES ('0c9e1b6e-3f5a-4c1d-9a8e-2b7f6d4c3a21','/uuid');\n";
    file_put_contents($dumpFile, $original);

    $processor = new FixMariadbMysqlUuidColumnType($dumpFile);
    $processor->process();

    expect(file_get_contents($dumpFile))->toBe($original);

    unlink($dumpFile);
});

it('fixes multiple uuid columns in the same file', function () {
    $dumpFile = tempnam(sys_get_temp_dir(), 'dump_');
    file_put_contents($dumpFile, implode("\n", [
        '  `id` uuid NOT NULL,',
        '  `name` varchar(255) NOT NULL,',
        '  `parent_id` uuid DEFAULT NULL,',
    ]) . "\n");

    $processor = new FixMariadbMysqlUuidColumnType($dumpFile);
    $processor->process();

    $content = file_get_contents($dumpFile);
    expect(substr_count($content, 'char(36)'))->toBe(2);
    expect($content)->not->toMatch('/`\s+uuid\b/');

    unlink($dumpFile);
});
