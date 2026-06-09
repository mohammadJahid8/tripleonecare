<?php

namespace App\Services\CsvImport;

final class CsvImportResult
{
    /**
     * @param  list<CsvImportError>  $errors
     */
    public function __construct(
        public int $successCount,
        public int $errorCount,
        public array $errors,
    ) {}
}
