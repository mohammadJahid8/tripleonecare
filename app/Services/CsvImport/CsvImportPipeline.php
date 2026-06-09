<?php

namespace App\Services\CsvImport;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use League\Csv\Reader;
use Throwable;

class CsvImportPipeline
{
    public function __construct(
        public int $chunkSize = 100,
    ) {}

    public function run(string $absolutePath, Importer $importer): CsvImportResult
    {
        $reader = Reader::createFromPath($absolutePath, 'r');
        $reader->setHeaderOffset(0);

        $headers = $reader->getHeader();
        $expected = array_keys($importer->columnMap());
        $missing = array_diff($expected, $headers);
        if (! empty($missing)) {
            throw new MissingHeaderException(
                'Missing required CSV header(s): '.implode(', ', $missing)
            );
        }

        $successCount = 0;
        $errorCount = 0;
        /** @var list<CsvImportError> $errors */
        $errors = [];
        $rowNumber = 1;

        $columnMap = $importer->columnMap();
        $rules = $importer->rules();
        $messages = $importer->messages();

        $buffer = [];
        foreach ($reader->getRecords() as $record) {
            $rowNumber++;
            $buffer[] = ['n' => $rowNumber, 'r' => $record];
            if (count($buffer) >= $this->chunkSize) {
                $this->processChunk($buffer, $columnMap, $rules, $messages, $importer, $successCount, $errorCount, $errors);
                $buffer = [];
            }
        }
        if (! empty($buffer)) {
            $this->processChunk($buffer, $columnMap, $rules, $messages, $importer, $successCount, $errorCount, $errors);
        }

        return new CsvImportResult($successCount, $errorCount, $errors);
    }

    /**
     * @param  array<int, array{n: int, r: array<string, mixed>}>  $buffer
     * @param  array<string, string>  $columnMap
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @param  list<CsvImportError>  $errors
     */
    private function processChunk(
        array $buffer,
        array $columnMap,
        array $rules,
        array $messages,
        Importer $importer,
        int &$successCount,
        int &$errorCount,
        array &$errors,
    ): void {
        foreach ($buffer as $entry) {
            $rowNumber = $entry['n'];
            $record = $entry['r'];

            $data = [];
            foreach ($columnMap as $header => $field) {
                $data[$field] = $record[$header] ?? null;
            }

            $validator = Validator::make($data, $rules, $messages);

            if ($validator->fails()) {
                $errorCount++;
                $errors[] = new CsvImportError(
                    rowNumber: $rowNumber,
                    messages: array_values(array_unique(Arr::flatten($validator->errors()->toArray()))),
                    row: $data,
                );

                continue;
            }

            try {
                $importer->handleRow($validator->validated());
                $successCount++;
            } catch (Throwable $e) {
                $errorCount++;
                $errors[] = new CsvImportError(
                    rowNumber: $rowNumber,
                    messages: [$e->getMessage()],
                    row: $data,
                );
            }
        }
    }
}
