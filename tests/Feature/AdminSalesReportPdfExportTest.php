<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Invoice;
use App\Models\PaymentLog;
use App\Models\Room;
use App\Services\SalesReportExcelExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSalesReportPdfExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
    }

    public function test_sales_report_pdf_export_route_downloads_valid_pdf(): void
    {
        Room::create([
            'room_number' => '101',
            'room_type' => 'Deluxe Room',
            'rate' => 2500.00,
            'status' => 'available',
        ]);

        $response = $this->get('/admin/sales-report/export-pdf?timeframe=today');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Sales_Report_', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringEndsWith('.pdf"', (string) $response->headers->get('Content-Disposition'));

        $content = $response->getContent();
        $this->assertNotEmpty($content);
        $this->assertStringStartsWith('%PDF-', $content);
    }

    public function test_sales_report_pdf_export_supports_all_filters(): void
    {
        $guest = Guest::create([
            'fname' => 'Juan',
            'lname' => 'Dela Cruz',
            'email' => 'juan@example.com',
            'contact' => '09181234567',
        ]);

        $room = Room::create([
            'room_number' => '103',
            'room_type' => 'Deluxe Suite',
            'rate' => 3000.00,
            'status' => 'available',
        ]);

        $booking = Booking::create([
            'guest_id' => $guest->id,
            'check_in_datetime' => now()->startOfWeek(),
            'check_out_datetime' => now()->endOfWeek(),
            'stay_type' => 'overnight',
            'booked_rooms' => ['103'],
            'nights' => 2,
            'status' => 'checked_out',
        ]);

        $invoice = Invoice::create([
            'booking_id' => $booking->id,
            'invoice_number' => 'INV-2026-W01',
            'room_charges' => 6000.00,
            'extra_charges_total' => 500.00,
            'grand_total' => 6500.00,
            'status' => 'paid',
        ]);

        PaymentLog::create([
            'invoice_id' => $invoice->id,
            'amount_paid' => 6500.00,
            'payment_method' => 'cash',
            'status' => 'successful',
            'paid_at' => now(),
        ]);

        // 1. Weekly filter
        $resWeekly = $this->get('/admin/sales-report/export-pdf?timeframe=weekly');
        $resWeekly->assertStatus(200);
        $resWeekly->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $resWeekly->getContent());

        // 2. This Month filter
        $resMonth = $this->get('/admin/sales-report/export-pdf?timeframe=this_month');
        $resMonth->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $resMonth->getContent());

        // 3. Yearly filter
        $resYearly = $this->get('/admin/sales-report/export-pdf?timeframe=yearly&year=2026');
        $resYearly->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $resYearly->getContent());

        // 4. Custom M/D/Y date filter
        $todayMdy = now()->format('n/j/Y');
        $resCustom = $this->get('/admin/sales-report/export-pdf?timeframe=custom&date='.$todayMdy);
        $resCustom->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $resCustom->getContent());
    }

    public function test_sales_report_pdf_export_contains_charts_and_financial_summaries(): void
    {
        $guest = Guest::create([
            'fname' => 'Maria',
            'lname' => 'Santos',
            'email' => 'maria@example.com',
            'contact' => '09123456789',
        ]);

        $room = Room::create([
            'room_number' => '102',
            'room_type' => 'Standard Room',
            'rate' => 1800.00,
            'status' => 'available',
        ]);

        $booking = Booking::create([
            'guest_id' => $guest->id,
            'check_in_datetime' => now()->startOfDay(),
            'check_out_datetime' => now()->endOfDay(),
            'stay_type' => 'overnight',
            'booked_rooms' => ['102'],
            'nights' => 1,
            'status' => 'checked_out',
        ]);

        $invoice = Invoice::create([
            'booking_id' => $booking->id,
            'invoice_number' => 'INV-20261128-0001',
            'room_charges' => 1800.00,
            'extra_charges_total' => 200.00,
            'grand_total' => 2000.00,
            'status' => 'paid',
        ]);

        PaymentLog::create([
            'invoice_id' => $invoice->id,
            'amount_paid' => 2000.00,
            'payment_method' => 'cash',
            'status' => 'successful',
            'paid_at' => now(),
        ]);

        $response = $this->get('/admin/sales-report/export-pdf?timeframe=today');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $pdfContent = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfContent);

        // Verify that DomPDF actually rendered the vector SVG chart colors into the PDF stream
        $decompressedStreams = '';
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdfContent, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded !== false) {
                    $decompressedStreams .= $decoded;
                }
            }
        }

        $this->assertStringContainsString('0.267 0.212 0.153', $decompressedStreams, 'Expected #443627 Espresso Brown vector chart fills in PDF');
        $this->assertStringContainsString('0.416 0.267 0.208', $decompressedStreams, 'Expected #6A4435 Vintage Brown vector chart fills in PDF');
        $this->assertStringContainsString('0.451 0.310 0.275', $decompressedStreams, 'Expected #734F46 Terracotta Brown occupancy bars in PDF');
        $this->assertStringContainsString('0.769 0.490 0.396', $decompressedStreams, 'Expected #C47D65 Warm Tan donut/stacked chart fills in PDF');

        // Verify the rendered Blade template is chart-only (no summary cards or data tables)
        $reportData = app(SalesReportExcelExportService::class)->collectReportData(['timeframe' => 'today']);
        $reportData['charts'] = [
            'revenue_column_uri' => 'data:image/svg+xml;base64,test',
            'composition_donut_uri' => 'data:image/svg+xml;base64,test',
            'target_pie_uri' => 'data:image/svg+xml;base64,test',
            'cashflow_bar_uri' => 'data:image/svg+xml;base64,test',
            'occupancy_bar_uri' => 'data:image/svg+xml;base64,test',
            'amenities_hbar_uri' => 'data:image/svg+xml;base64,test',
            'invoices_stacked_uri' => 'data:image/svg+xml;base64,test',
        ];
        $html = view('Administrator.pdf.sales-report', [
            'data' => $reportData,
            'generatedAt' => 'Nov 29, 2026',
        ])->render();

        $this->assertStringNotContainsString('kpi-card', $html);
        $this->assertStringNotContainsString('data-table', $html);
        $this->assertStringNotContainsString('Report Type:', $html);
        $this->assertStringNotContainsString('Visual Chart Report', $html);
        $this->assertSame(7, substr_count($html, 'class="chart-img"'));
    }
}
