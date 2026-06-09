<?php

namespace Tests\Unit\Services;

use App\Services\PdfReportService;
use Tests\TestCase;

class PdfReportServiceTest extends TestCase
{
    public function test_renders_a_blade_view_to_pdf_bytes(): void
    {
        $service = new PdfReportService;

        $bytes = $service->render(
            view: 'pdf.test-fixture',
            data: ['title' => 'Sprint 2 Test', 'serial' => 'TEST-001'],
        );

        $this->assertIsString($bytes);
        $this->assertStringStartsWith('%PDF-', $bytes, 'Output should be a valid PDF binary.');
        $this->assertGreaterThan(500, strlen($bytes), 'PDF should be reasonably sized.');
    }

    public function test_default_paper_is_a4(): void
    {
        $service = new PdfReportService;

        $defaultBytes = $service->render(view: 'pdf.test-fixture', data: ['title' => 'X', 'serial' => 'Y']);
        $explicitA4 = $service->render(view: 'pdf.test-fixture', data: ['title' => 'X', 'serial' => 'Y'], paper: 'a4');

        $this->assertSame(strlen($defaultBytes), strlen($explicitA4));
    }

    public function test_landscape_orientation_produces_different_output(): void
    {
        $service = new PdfReportService;

        $portrait = $service->render(view: 'pdf.test-fixture', data: ['title' => 'X', 'serial' => 'Y']);
        $landscape = $service->render(view: 'pdf.test-fixture', data: ['title' => 'X', 'serial' => 'Y'], orientation: 'landscape');

        // Different orientation produces different MediaBox metadata and content stream.
        // We compare hashes (not lengths) because swapping width/height can yield identical
        // byte counts for trivial content even though the bytes themselves differ.
        $this->assertNotSame(md5($portrait), md5($landscape));
    }
}
