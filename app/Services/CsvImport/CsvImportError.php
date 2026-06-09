<?php

namespace App\Services\CsvImport;

final class CsvImportError
{
    /**
     * @param  list<string>  $messages
     * @param  array<string, mixed>  $row
     */
    public function __construct(
        public int $rowNumber,
        public array $messages,
        public array $row,
    ) {}
}
