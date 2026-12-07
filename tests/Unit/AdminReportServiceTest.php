<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\PaymentStatus;
use App\Http\Controllers\Admin\ReportController;
use App\Models\User;
use App\Services\AdminReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AdminReportServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_collected_payment_statuses_exclude_pending_failed_and_authorized(): void
    {
        $statuses = AdminReportService::collectedPaymentStatuses();

        $this->assertContains(PaymentStatus::PAID->value, $statuses);
        $this->assertContains(PaymentStatus::PARTIALLY_REFUNDED->value, $statuses);
        $this->assertContains(PaymentStatus::REFUNDED->value, $statuses);
        $this->assertNotContains(PaymentStatus::PENDING->value, $statuses);
        $this->assertNotContains(PaymentStatus::FAILED->value, $statuses);
        $this->assertNotContains(PaymentStatus::AUTHORIZED->value, $statuses);
        $this->assertNotContains(PaymentStatus::CANCELLED->value, $statuses);
    }

    public function test_date_range_resolves_in_store_timezone_and_converts_to_utc(): void
    {
        $service = new AdminReportService();
        $range = $service->resolveDateRange('2026-12-01', '2026-12-07', 'America/New_York');

        $this->assertSame('2026-12-01', $range['date_from']);
        $this->assertSame('2026-12-07', $range['date_to']);
        $this->assertSame('America/New_York', $range['timezone']);
        $this->assertSame('2026-12-01 05:00:00', $range['start_utc']->toDateTimeString());
        $this->assertSame('2026-12-08 04:59:59', $range['end_utc']->toDateTimeString());
    }

    public function test_date_range_rejects_inverted_or_unbounded_ranges(): void
    {
        $service = new AdminReportService();

        try {
            $service->resolveDateRange('2026-12-10', '2026-12-01', 'UTC');
            $this->fail('Expected ValidationException for inverted date range.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('date_from', $e->errors());
        }

        $this->expectException(ValidationException::class);
        $service->resolveDateRange('2025-01-01', '2026-12-01', 'UTC');
    }

    public function test_currency_summaries_separate_currencies_and_handle_partial_and_full_refunds(): void
    {
        $orderRows = [
            [
                'currency' => 'USD',
                'orders_count' => 2,
                'gross_sales' => 200.00,
                'discounts' => 20.00,
                'shipping_collected' => 10.00,
                'tax_collected' => 14.40,
                'gross_collected_total' => 204.40,
            ],
            [
                'currency' => 'EUR',
                'orders_count' => 1,
                'gross_sales' => 100.00,
                'discounts' => 0.00,
                'shipping_collected' => 0.00,
                'tax_collected' => 0.00,
                'gross_collected_total' => 100.00,
            ],
        ];

        $refundRows = [
            ['currency' => 'USD', 'refund_totals' => 45.50], // partial refund
            ['currency' => 'EUR', 'refund_totals' => 100.00], // full refund
        ];

        $summaries = AdminReportService::aggregateCurrencySummaries($orderRows, $refundRows);

        $this->assertCount(2, $summaries);

        // Sorted alphabetically: EUR then USD
        $eur = $summaries[0];
        $this->assertSame('EUR', $eur['currency']);
        $this->assertSame(1, $eur['completed_orders']);
        $this->assertSame(0.00, $eur['net_sales']);
        $this->assertSame(100.00, $eur['average_order_value']);

        $usd = $summaries[1];
        $this->assertSame('USD', $usd['currency']);
        $this->assertSame(2, $usd['completed_orders']);
        $this->assertSame(200.00, $usd['gross_sales']);
        $this->assertSame(20.00, $usd['discounts']);
        $this->assertSame(45.50, $usd['refund_totals']);
        $this->assertSame(134.50, $usd['net_sales']);
        $this->assertSame(158.90, $usd['net_collected_total']);
        $this->assertSame(102.20, $usd['average_order_value']);
    }

    public function test_empty_periods_return_empty_collections_and_zero_aov(): void
    {
        $this->assertSame([], AdminReportService::aggregateCurrencySummaries([], []));
        $this->assertSame([], AdminReportService::aggregateSalesOverTime([], [], 'UTC'));

        $refundOnly = AdminReportService::aggregateCurrencySummaries([], [
            ['currency' => 'USD', 'refund_totals' => 25.00],
        ]);
        $this->assertSame(0.00, $refundOnly[0]['average_order_value']);
        $this->assertSame(-25.00, $refundOnly[0]['net_sales']);
    }

    public function test_sales_over_time_buckets_by_store_timezone_and_currency(): void
    {
        $orders = [
            // 2026-12-02 03:00 UTC is 2026-12-01 22:00 EST in America/New_York
            ['utc_timestamp' => '2026-12-02 03:00:00', 'currency' => 'USD', 'subtotal' => 120.00, 'discount' => 15.00],
            ['utc_timestamp' => '2026-12-02 15:00:00', 'currency' => 'USD', 'subtotal' => 80.00, 'discount' => 0.00],
        ];
        $refunds = [
            ['utc_timestamp' => '2026-12-02 04:00:00', 'currency' => 'USD', 'amount' => 30.00],
        ];

        $series = AdminReportService::aggregateSalesOverTime($orders, $refunds, 'America/New_York');

        $this->assertCount(2, $series);
        $this->assertSame('2026-12-01', $series[0]['date']);
        $this->assertSame(1, $series[0]['orders_count']);
        $this->assertSame(75.00, $series[0]['net_sales']);

        $this->assertSame('2026-12-02', $series[1]['date']);
        $this->assertSame(1, $series[1]['orders_count']);
        $this->assertSame(80.00, $series[1]['net_sales']);
    }

    public function test_csv_formula_injection_sanitization(): void
    {
        $this->assertSame("'=SUM(A1:A2)", AdminReportService::sanitizeCsvCell('=SUM(A1:A2)'));
        $this->assertSame("'+cmd|'/C calc'!A0", AdminReportService::sanitizeCsvCell("+cmd|'/C calc'!A0"));
        $this->assertSame("'-10+20", AdminReportService::sanitizeCsvCell('-10+20'));
        $this->assertSame("'@SUM(1+1)", AdminReportService::sanitizeCsvCell('@SUM(1+1)'));
        $this->assertSame("'\t=1+1", AdminReportService::sanitizeCsvCell("\t=1+1"));
        $this->assertSame("'\r=1+1", AdminReportService::sanitizeCsvCell("\r=1+1"));
        $this->assertSame("' =HYPERLINK(\"http://evil\")", AdminReportService::sanitizeCsvCell(' =HYPERLINK("http://evil")'));
        $this->assertSame('Classic Linen Shirt', AdminReportService::sanitizeCsvCell('Classic Linen Shirt'));
    }

    public function test_unauthorized_admin_cannot_access_reports_or_export(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('isSuperAdmin')->andReturn(false);
        $user->shouldReceive('hasRole')->with(['super_admin', 'admin'])->andReturn(false);
        $user->shouldReceive('hasPermission')->with('payments.view')->andReturn(false);

        $reportService = Mockery::mock(AdminReportService::class);
        $controller = new ReportController($reportService);

        $request = Request::create('/admin/reports', 'GET');
        $request->setUserResolver(fn () => $user);

        try {
            $controller->index($request);
            $this->fail('Expected 403 HttpException on unauthorized index.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $exportRequest = Request::create('/admin/reports/export', 'GET', ['type' => 'summary']);
        $exportRequest->setUserResolver(fn () => $user);

        try {
            $controller->export($exportRequest);
            $this->fail('Expected 403 HttpException on unauthorized export.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_csv_export_respects_filters_and_sanitizes_dangerous_product_names(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('isSuperAdmin')->andReturn(false);
        $user->shouldReceive('hasRole')->with(['super_admin', 'admin'])->andReturn(false);
        $user->shouldReceive('hasPermission')->with('payments.view')->andReturn(true);

        $reportService = Mockery::mock(AdminReportService::class);
        $reportService->shouldReceive('buildReport')
            ->with('2026-12-01', '2026-12-07', 'USD')
            ->once()
            ->andReturn([
                'filters' => [
                    'date_from' => '2026-12-01',
                    'date_to' => '2026-12-07',
                    'timezone' => 'America/New_York',
                    'currency' => 'USD',
                ],
                'top_products' => [
                    [
                        'currency' => 'USD',
                        'product_id' => 11,
                        'product_name' => '=HYPERLINK("http://example.com","Click")',
                        'product_sku' => '-SKU001',
                        'units_sold' => 3,
                        'gross_sales' => 150.00,
                        'discounts' => 15.00,
                        'net_sales' => 135.00,
                    ],
                ],
            ]);

        $controller = new ReportController($reportService);
        $request = Request::create('/admin/reports/export', 'GET', [
            'type' => 'products',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-07',
            'currency' => 'USD',
        ]);
        $request->setUserResolver(fn () => $user);

        $response = $controller->export($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('wearday-report-products-2026-12-01-to-2026-12-07.csv', (string) $response->headers->get('Content-Disposition'));

        ob_start();
        $response->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'-SKU001", $csv);
        $this->assertStringContainsString('135.00', $csv);
    }
}
