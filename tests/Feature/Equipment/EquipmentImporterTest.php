<?php

namespace Tests\Feature\Equipment;

use App\Models\Equipment;
use App\Services\CsvImport\CsvImportPipeline;
use App\Services\Equipment\EquipmentImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class EquipmentImporterTest extends TestCase
{
    use RefreshDatabase;

    private function writeCsv(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'equip-csv-');
        File::put($path, $contents);

        return $path;
    }

    public function test_imports_valid_rows_via_pipeline(): void
    {
        $csv = <<<'CSV'
serial_number,type,status,cost,value,location,notes
SN-001,Defibrillator,available,150.00,200.00,Auckland,Spare
SN-002,Trauma Bag,available,99.50,120,Wellington,
CSV;

        $path = $this->writeCsv($csv);

        $result = (new CsvImportPipeline)->run($path, new EquipmentImporter);

        $this->assertSame(2, $result->successCount);
        $this->assertSame(0, $result->errorCount);
        $this->assertDatabaseHas('equipment', [
            'serial_number' => 'SN-001',
            'type' => 'Defibrillator',
            'cost_cents' => 15000,
            'value_cents' => 20000,
        ]);
        $this->assertDatabaseHas('equipment', [
            'serial_number' => 'SN-002',
            'cost_cents' => 9950,
        ]);
    }

    public function test_collects_validation_errors_for_bad_rows(): void
    {
        $csv = <<<'CSV'
serial_number,type,status,cost,value,location,notes
,Defibrillator,available,,,,
SN-002,,available,,,,
SN-003,OK,banana,,,,
CSV;

        $path = $this->writeCsv($csv);

        $result = (new CsvImportPipeline)->run($path, new EquipmentImporter);

        $this->assertSame(0, $result->successCount);
        $this->assertSame(3, $result->errorCount);
        $this->assertCount(3, $result->errors);
    }

    public function test_idempotent_on_serial(): void
    {
        $csv = <<<'CSV'
serial_number,type,status,cost,value,location,notes
SN-100,AED,available,,,,
SN-100,AED,available,,,,
CSV;

        $path = $this->writeCsv($csv);

        $result = (new CsvImportPipeline)->run($path, new EquipmentImporter);

        $this->assertSame(2, $result->successCount);
        $this->assertSame(1, Equipment::where('serial_number', 'SN-100')->count());
    }
}
