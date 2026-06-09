<?php

namespace Tests\Feature\Services\CsvImport;

use App\Services\CsvImport\CsvImportPipeline;
use App\Services\CsvImport\CsvImportResult;
use App\Services\CsvImport\Importer;
use App\Services\CsvImport\MissingHeaderException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CsvImportPipelineTest extends TestCase
{
    use RefreshDatabase;

    private string $csvPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->csvPath = storage_path('framework/testing/csv-import-test.csv');
        File::ensureDirectoryExists(dirname($this->csvPath));
    }

    protected function tearDown(): void
    {
        @unlink($this->csvPath);
        parent::tearDown();
    }

    private function writeCsv(string $contents): void
    {
        file_put_contents($this->csvPath, $contents);
    }

    private function makeImporter(): Importer
    {
        return new class implements Importer
        {
            public array $handled = [];

            public function columnMap(): array
            {
                return ['name' => 'name', 'email' => 'email', 'age' => 'age'];
            }

            public function rules(): array
            {
                return [
                    'name' => ['required', 'string', 'max:50'],
                    'email' => ['required', 'email'],
                    'age' => ['required', 'integer', 'min:0'],
                ];
            }

            public function messages(): array
            {
                return [];
            }

            public function handleRow(array $data): void
            {
                $this->handled[] = $data;
            }
        };
    }

    public function test_imports_all_valid_rows(): void
    {
        $this->writeCsv("name,email,age\nAlice,a@example.com,30\nBob,b@example.com,25\n");
        $importer = $this->makeImporter();

        $result = (new CsvImportPipeline)->run($this->csvPath, $importer);

        $this->assertInstanceOf(CsvImportResult::class, $result);
        $this->assertSame(2, $result->successCount);
        $this->assertSame(0, $result->errorCount);
        $this->assertCount(2, $importer->handled);
        $this->assertSame('Alice', $importer->handled[0]['name']);
    }

    public function test_collects_validation_errors_per_row_with_row_numbers(): void
    {
        $this->writeCsv("name,email,age\nAlice,a@example.com,30\n,not-an-email,abc\nCarol,c@example.com,40\n");
        $importer = $this->makeImporter();

        $result = (new CsvImportPipeline)->run($this->csvPath, $importer);

        $this->assertSame(2, $result->successCount);
        $this->assertSame(1, $result->errorCount);
        $this->assertCount(1, $result->errors);

        $error = $result->errors[0];
        $this->assertSame(3, $error->rowNumber, 'Row 3 (data row 2) should be flagged.');
        $this->assertNotEmpty($error->messages);
        $this->assertCount(2, $importer->handled, 'Only valid rows reach handleRow.');
    }

    public function test_chunks_large_files(): void
    {
        $rows = ['name,email,age'];
        for ($i = 1; $i <= 250; $i++) {
            $rows[] = "User{$i},u{$i}@example.com,{$i}";
        }
        $this->writeCsv(implode("\n", $rows)."\n");
        $importer = $this->makeImporter();

        $result = (new CsvImportPipeline(chunkSize: 50))->run($this->csvPath, $importer);

        $this->assertSame(250, $result->successCount);
        $this->assertSame(0, $result->errorCount);
        $this->assertCount(250, $importer->handled);
    }

    public function test_throws_when_required_header_is_missing(): void
    {
        $this->writeCsv("name,email\nAlice,a@example.com\n");
        $importer = $this->makeImporter();

        $this->expectException(MissingHeaderException::class);

        (new CsvImportPipeline)->run($this->csvPath, $importer);
    }

    public function test_handle_row_exception_is_captured_as_error(): void
    {
        $this->writeCsv("name,email,age\nAlice,a@example.com,30\nBob,b@example.com,25\n");
        $importer = new class implements Importer
        {
            public function columnMap(): array
            {
                return ['name' => 'name', 'email' => 'email', 'age' => 'age'];
            }

            public function rules(): array
            {
                return ['name' => 'required', 'email' => 'required|email', 'age' => 'required|integer'];
            }

            public function messages(): array
            {
                return [];
            }

            public function handleRow(array $data): void
            {
                if ($data['name'] === 'Bob') {
                    throw new \RuntimeException('Bob is forbidden');
                }
            }
        };

        $result = (new CsvImportPipeline)->run($this->csvPath, $importer);

        $this->assertSame(1, $result->successCount);
        $this->assertSame(1, $result->errorCount);
        $this->assertSame(3, $result->errors[0]->rowNumber);
        $this->assertStringContainsString('Bob is forbidden', $result->errors[0]->messages[0]);
    }
}
