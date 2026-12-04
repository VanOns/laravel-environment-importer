<?php

namespace VanOns\LaravelEnvironmentImporter\Processors\Database;

class FixMariadbMysqlUuidColumnType extends DatabaseProcessor
{
    /**
     * Only applies when importing a MariaDB dump into MySQL, since MariaDB 10.7+ has a native `uuid` column type
     * (used by Laravel's `uuid()` column) that MySQL does not support.
     */
    public function applies(): bool
    {
        return ($this->options['source_db_type'] ?? null) === 'mariadb'
            && ($this->options['target_db_type'] ?? null) === 'mysql';
    }

    public function process(): void
    {
        $inputHandle = fopen($this->dumpFile, 'rb');
        $tempFile = $this->dumpFile . '.tmp';
        $outputHandle = fopen($tempFile, 'wb');

        while (($line = fgets($inputHandle)) !== false) {
            // MariaDB dumps uuid values as 36-character strings, so char(36), which Laravel uses for uuid columns
            // on MySQL, keeps the data intact.
            $fixedLine = preg_replace('/^(\s*`[^`]+`\s+)uuid\b/i', '$1char(36)', $line);
            fwrite($outputHandle, $fixedLine);
        }

        fclose($inputHandle);
        fclose($outputHandle);
        rename($tempFile, $this->dumpFile);
    }
}
