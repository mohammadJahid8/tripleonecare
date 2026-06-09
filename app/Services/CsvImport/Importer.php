<?php

namespace App\Services\CsvImport;

interface Importer
{
    /**
     * Map of CSV column header to field name in the validated data array.
     *
     * @return array<string, string>
     */
    public function columnMap(): array;

    /**
     * Validation rules per field name.
     *
     * @return array<string, mixed>
     */
    public function rules(): array;

    /**
     * Optional custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array;

    /**
     * Persist or otherwise act on a validated row. Throw to record an error.
     *
     * @param  array<string, mixed>  $data
     */
    public function handleRow(array $data): void;
}
