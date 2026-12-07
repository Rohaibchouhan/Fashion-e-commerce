<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(protected AdminReportService $reportService) {}

    public function index(Request $request)
    {
        $this->authorizeReports($request);

        $validated = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'currency' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
        ]);

        $report = $this->reportService->buildReport(
            $validated['date_from'] ?? null,
            $validated['date_to'] ?? null,
            $validated['currency'] ?? null,
        );

        return view('admin.reports.index', compact('report'));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeReports($request);

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(['summary', 'sales_over_time', 'products', 'categories', 'customers'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'currency' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
        ]);

        $report = $this->reportService->buildReport(
            $validated['date_from'] ?? null,
            $validated['date_to'] ?? null,
            $validated['currency'] ?? null,
        );

        $type = $validated['type'];
        $from = preg_replace('/[^0-9-]/', '', $report['filters']['date_from']);
        $to = preg_replace('/[^0-9-]/', '', $report['filters']['date_to']);
        $filename = "wearday-report-{$type}-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($type, $report) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for clean spreadsheet encoding
            fwrite($handle, "\xEF\xBB\xBF");

            $writeRow = function (array $row) use ($handle) {
                fputcsv($handle, array_map([AdminReportService::class, 'sanitizeCsvCell'], $row));
            };

            if ($type === 'summary') {
                $writeRow([
                    'Currency',
                    'Completed Orders',
                    'Gross Sales',
                    'Discounts',
                    'Processed Refunds',
                    'Net Sales',
                    'Shipping Collected',
                    'Tax Collected',
                    'Gross Collected Total',
                    'Net Collected Total',
                    'Average Order Value',
                ]);

                foreach ($report['currency_summaries'] as $row) {
                    $writeRow([
                        $row['currency'],
                        $row['completed_orders'],
                        number_format((float) $row['gross_sales'], 2, '.', ''),
                        number_format((float) $row['discounts'], 2, '.', ''),
                        number_format((float) $row['refund_totals'], 2, '.', ''),
                        number_format((float) $row['net_sales'], 2, '.', ''),
                        number_format((float) $row['shipping_collected'], 2, '.', ''),
                        number_format((float) $row['tax_collected'], 2, '.', ''),
                        number_format((float) $row['gross_collected_total'], 2, '.', ''),
                        number_format((float) $row['net_collected_total'], 2, '.', ''),
                        number_format((float) $row['average_order_value'], 2, '.', ''),
                    ]);
                }
            } elseif ($type === 'sales_over_time') {
                $writeRow(['Date', 'Currency', 'Completed Orders', 'Gross Sales', 'Discounts', 'Processed Refunds', 'Net Sales']);
                foreach ($report['sales_over_time'] as $row) {
                    $writeRow([
                        $row['date'],
                        $row['currency'],
                        $row['orders_count'],
                        number_format((float) $row['gross_sales'], 2, '.', ''),
                        number_format((float) $row['discounts'], 2, '.', ''),
                        number_format((float) $row['refund_totals'], 2, '.', ''),
                        number_format((float) $row['net_sales'], 2, '.', ''),
                    ]);
                }
            } elseif ($type === 'products') {
                $writeRow(['Currency', 'Product ID', 'Product Name', 'SKU', 'Units Sold', 'Gross Item Sales', 'Item Discounts', 'Net Item Sales']);
                foreach ($report['top_products'] as $row) {
                    $writeRow([
                        $row['currency'],
                        $row['product_id'],
                        $row['product_name'],
                        $row['product_sku'],
                        $row['units_sold'],
                        number_format((float) $row['gross_sales'], 2, '.', ''),
                        number_format((float) $row['discounts'], 2, '.', ''),
                        number_format((float) $row['net_sales'], 2, '.', ''),
                    ]);
                }
            } elseif ($type === 'categories') {
                $writeRow(['Currency', 'Category', 'Units Sold', 'Gross Item Sales', 'Item Discounts', 'Net Item Sales']);
                foreach ($report['sales_by_category'] as $row) {
                    $writeRow([
                        $row['currency'],
                        $row['category_name'],
                        $row['units_sold'],
                        number_format((float) $row['gross_sales'], 2, '.', ''),
                        number_format((float) $row['discounts'], 2, '.', ''),
                        number_format((float) $row['net_sales'], 2, '.', ''),
                    ]);
                }
            } elseif ($type === 'customers') {
                $writeRow(['Date', 'New Customers']);
                foreach ($report['new_customers_over_time'] as $row) {
                    $writeRow([
                        $row['date'],
                        $row['new_customers'],
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    protected function authorizeReports(Request $request): void
    {
        $user = $request->user();
        if (
            !$user
            || (!$user->isSuperAdmin() && !$user->hasRole(['super_admin', 'admin']) && !$user->hasPermission('payments.view'))
        ) {
            abort(403, 'Unauthorized. Administrative permission (payments.view) required.');
        }
    }
}
