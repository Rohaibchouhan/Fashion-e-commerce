<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Setting;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminReportService
{
    public const MAX_RANGE_DAYS = 366;

    /**
     * Payment statuses that represent collected customer funds (even if later refunded).
     *
     * @return array<int, string>
     */
    public static function collectedPaymentStatuses(): array
    {
        return [
            PaymentStatus::PAID->value,
            PaymentStatus::PARTIALLY_REFUNDED->value,
            PaymentStatus::REFUNDED->value,
        ];
    }

    /**
     * Resolve and validate the reporting date range in the store's operational timezone.
     *
     * @return array{
     *     date_from: string,
     *     date_to: string,
     *     timezone: string,
     *     start_utc: CarbonImmutable,
     *     end_utc: CarbonImmutable
     * }
     */
    public function resolveDateRange(?string $dateFrom, ?string $dateTo, ?string $timezone = null): array
    {
        $tz = $timezone ?: (string) Setting::get('timezone', config('app.timezone', 'UTC'));
        if (!in_array($tz, timezone_identifiers_list(), true)) {
            $tz = 'UTC';
        }

        $nowLocal = CarbonImmutable::now($tz);
        $fromStr = $dateFrom ?: $nowLocal->subDays(29)->toDateString();
        $toStr = $dateTo ?: $nowLocal->toDateString();

        try {
            $fromLocal = CarbonImmutable::createFromFormat('Y-m-d', $fromStr, $tz)->startOfDay();
            $toLocal = CarbonImmutable::createFromFormat('Y-m-d', $toStr, $tz)->endOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'date_from' => 'Invalid date format. Use YYYY-MM-DD.',
            ]);
        }

        if ($fromLocal->gt($toLocal)) {
            throw ValidationException::withMessages([
                'date_from' => 'Start date must be on or before end date.',
            ]);
        }

        if ($fromLocal->diffInDays($toLocal) > self::MAX_RANGE_DAYS) {
            throw ValidationException::withMessages([
                'date_to' => 'Date range cannot exceed ' . self::MAX_RANGE_DAYS . ' days.',
            ]);
        }

        return [
            'date_from' => $fromLocal->toDateString(),
            'date_to' => $toLocal->toDateString(),
            'timezone' => $tz,
            'start_utc' => $fromLocal->setTimezone('UTC'),
            'end_utc' => $toLocal->setTimezone('UTC'),
        ];
    }

    /**
     * Build the full read-only analytics report for the given date range and optional currency.
     *
     * @return array<string, mixed>
     */
    public function buildReport(?string $dateFrom = null, ?string $dateTo = null, ?string $currencyFilter = null): array
    {
        $range = $this->resolveDateRange($dateFrom, $dateTo);
        $defaultCurrency = strtoupper((string) Setting::get('currency', 'USD'));
        $currencyFilter = $currencyFilter ? strtoupper(trim($currencyFilter)) : null;

        $startUtc = $range['start_utc']->toDateTimeString();
        $endUtc = $range['end_utc']->toDateTimeString();

        $orderCounts = $this->fetchOrderCounts($startUtc, $endUtc);
        $orderFinancialRows = $this->fetchCollectedOrderFinancials($startUtc, $endUtc, $defaultCurrency, $currencyFilter);
        $refundRows = $this->fetchProcessedRefunds($startUtc, $endUtc, $defaultCurrency, $currencyFilter);

        $currencySummaries = self::aggregateCurrencySummaries($orderFinancialRows, $refundRows);

        $dailyOrderRows = $this->fetchDailyCollectedOrders($startUtc, $endUtc, $defaultCurrency, $currencyFilter);
        $dailyRefundRows = $this->fetchDailyProcessedRefunds($startUtc, $endUtc, $defaultCurrency, $currencyFilter);
        $salesOverTime = self::aggregateSalesOverTime($dailyOrderRows, $dailyRefundRows, $range['timezone']);

        $topProducts = $this->fetchTopProducts($startUtc, $endUtc, $defaultCurrency, $currencyFilter, 20);
        $salesByCategory = $this->fetchSalesByCategory($startUtc, $endUtc, $defaultCurrency, $currencyFilter);
        $customerSeries = $this->fetchNewCustomersOverTime($startUtc, $endUtc, $range['timezone']);

        $availableCurrencies = collect($currencySummaries)->pluck('currency')->values()->all();
        if (empty($availableCurrencies)) {
            $availableCurrencies = [$defaultCurrency];
        }

        return [
            'filters' => [
                'date_from' => $range['date_from'],
                'date_to' => $range['date_to'],
                'timezone' => $range['timezone'],
                'currency' => $currencyFilter,
                'default_currency' => $defaultCurrency,
                'available_currencies' => $availableCurrencies,
            ],
            'order_counts' => $orderCounts,
            'currency_summaries' => $currencySummaries,
            'sales_over_time' => $salesOverTime,
            'top_products' => $topProducts,
            'sales_by_category' => $salesByCategory,
            'new_customers_total' => $customerSeries['total'],
            'new_customers_over_time' => $customerSeries['daily'],
            'generated_at' => Carbon::now($range['timezone'])->toIso8601String(),
        ];
    }

    /**
     * Aggregate per-currency financial metrics from collected order rows and processed refund rows.
     *
     * @param array<int, array<string, mixed>> $orderRows
     * @param array<int, array<string, mixed>> $refundRows
     * @return array<int, array<string, mixed>>
     */
    public static function aggregateCurrencySummaries(array $orderRows, array $refundRows): array
    {
        $byCurrency = [];

        foreach ($orderRows as $row) {
            $currency = strtoupper((string) ($row['currency'] ?? 'USD'));
            if (!isset($byCurrency[$currency])) {
                $byCurrency[$currency] = self::emptyCurrencySummary($currency);
            }

            $byCurrency[$currency]['completed_orders'] += (int) ($row['orders_count'] ?? 0);
            $byCurrency[$currency]['gross_sales'] += (float) ($row['gross_sales'] ?? 0);
            $byCurrency[$currency]['discounts'] += (float) ($row['discounts'] ?? 0);
            $byCurrency[$currency]['shipping_collected'] += (float) ($row['shipping_collected'] ?? 0);
            $byCurrency[$currency]['tax_collected'] += (float) ($row['tax_collected'] ?? 0);
            $byCurrency[$currency]['gross_collected_total'] += (float) ($row['gross_collected_total'] ?? 0);
        }

        foreach ($refundRows as $row) {
            $currency = strtoupper((string) ($row['currency'] ?? 'USD'));
            if (!isset($byCurrency[$currency])) {
                $byCurrency[$currency] = self::emptyCurrencySummary($currency);
            }

            $byCurrency[$currency]['refund_totals'] += (float) ($row['refund_totals'] ?? 0);
        }

        foreach ($byCurrency as $currency => &$summary) {
            $summary['gross_sales'] = round($summary['gross_sales'], 2);
            $summary['discounts'] = round($summary['discounts'], 2);
            $summary['shipping_collected'] = round($summary['shipping_collected'], 2);
            $summary['tax_collected'] = round($summary['tax_collected'], 2);
            $summary['gross_collected_total'] = round($summary['gross_collected_total'], 2);
            $summary['refund_totals'] = round($summary['refund_totals'], 2);
            $summary['net_sales'] = round($summary['gross_sales'] - $summary['discounts'] - $summary['refund_totals'], 2);
            $summary['net_collected_total'] = round($summary['gross_collected_total'] - $summary['refund_totals'], 2);
            $summary['average_order_value'] = $summary['completed_orders'] > 0
                ? round($summary['gross_collected_total'] / $summary['completed_orders'], 2)
                : 0.00;
        }
        unset($summary);

        ksort($byCurrency);

        return array_values($byCurrency);
    }

    /**
     * Aggregate daily sales over time in the store timezone, grouped by local date and currency.
     *
     * @param array<int, array<string, mixed>> $orderRows Each with utc_timestamp, currency, subtotal, discount, total
     * @param array<int, array<string, mixed>> $refundRows Each with utc_timestamp, currency, amount
     * @return array<int, array<string, mixed>>
     */
    public static function aggregateSalesOverTime(array $orderRows, array $refundRows, string $timezone): array
    {
        $buckets = [];

        foreach ($orderRows as $row) {
            $localDate = self::utcTimestampToLocalDate((string) $row['utc_timestamp'], $timezone);
            $currency = strtoupper((string) ($row['currency'] ?? 'USD'));
            $key = $localDate . '|' . $currency;

            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'date' => $localDate,
                    'currency' => $currency,
                    'orders_count' => 0,
                    'gross_sales' => 0.0,
                    'discounts' => 0.0,
                    'refund_totals' => 0.0,
                    'net_sales' => 0.0,
                ];
            }

            $buckets[$key]['orders_count'] += 1;
            $buckets[$key]['gross_sales'] += (float) ($row['subtotal'] ?? 0);
            $buckets[$key]['discounts'] += (float) ($row['discount'] ?? 0);
        }

        foreach ($refundRows as $row) {
            $localDate = self::utcTimestampToLocalDate((string) $row['utc_timestamp'], $timezone);
            $currency = strtoupper((string) ($row['currency'] ?? 'USD'));
            $key = $localDate . '|' . $currency;

            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'date' => $localDate,
                    'currency' => $currency,
                    'orders_count' => 0,
                    'gross_sales' => 0.0,
                    'discounts' => 0.0,
                    'refund_totals' => 0.0,
                    'net_sales' => 0.0,
                ];
            }

            $buckets[$key]['refund_totals'] += (float) ($row['amount'] ?? 0);
        }

        foreach ($buckets as &$bucket) {
            $bucket['gross_sales'] = round($bucket['gross_sales'], 2);
            $bucket['discounts'] = round($bucket['discounts'], 2);
            $bucket['refund_totals'] = round($bucket['refund_totals'], 2);
            $bucket['net_sales'] = round($bucket['gross_sales'] - $bucket['discounts'] - $bucket['refund_totals'], 2);
        }
        unset($bucket);

        usort($buckets, fn (array $a, array $b) => [$a['date'], $a['currency']] <=> [$b['date'], $b['currency']]);

        return $buckets;
    }

    /**
     * Neutralize spreadsheet formula injection characters in CSV cell output.
     */
    public static function sanitizeCsvCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        $trimmed = ltrim($str, " \t\r\n");
        $firstChar = $str[0];
        $trimmedFirst = $trimmed !== '' ? $trimmed[0] : '';

        if (
            in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)
            || in_array($trimmedFirst, ['=', '+', '-', '@'], true)
        ) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * @return array<string, mixed>
     */
    private static function emptyCurrencySummary(string $currency): array
    {
        return [
            'currency' => $currency,
            'completed_orders' => 0,
            'gross_sales' => 0.00,
            'discounts' => 0.00,
            'shipping_collected' => 0.00,
            'tax_collected' => 0.00,
            'gross_collected_total' => 0.00,
            'refund_totals' => 0.00,
            'net_sales' => 0.00,
            'net_collected_total' => 0.00,
            'average_order_value' => 0.00,
        ];
    }

    private static function utcTimestampToLocalDate(string $utcTimestamp, string $timezone): string
    {
        return CarbonImmutable::parse($utcTimestamp, 'UTC')
            ->setTimezone($timezone)
            ->toDateString();
    }

    /**
     * @return array<string, int>
     */
    private function fetchOrderCounts(string $startUtc, string $endUtc): array
    {
        $row = $this->baseRealOrdersQuery($startUtc, $endUtc)
            ->selectRaw('COUNT(*) as total_orders')
            ->selectRaw("SUM(CASE WHEN status != ? AND payment_status IN (?, ?, ?) THEN 1 ELSE 0 END) as completed_orders", [
                OrderStatus::CANCELLED->value,
                PaymentStatus::PAID->value,
                PaymentStatus::PARTIALLY_REFUNDED->value,
                PaymentStatus::REFUNDED->value,
            ])
            ->selectRaw("SUM(CASE WHEN status != ? AND payment_status IN (?, ?, ?) THEN 1 ELSE 0 END) as pending_orders", [
                OrderStatus::CANCELLED->value,
                PaymentStatus::PENDING->value,
                PaymentStatus::AWAITING_VERIFICATION->value,
                PaymentStatus::AUTHORIZED->value,
            ])
            ->selectRaw("SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as failed_orders", [
                PaymentStatus::FAILED->value,
            ])
            ->selectRaw("SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cancelled_orders", [
                OrderStatus::CANCELLED->value,
            ])
            ->first();

        return [
            'total_orders' => (int) ($row->total_orders ?? 0),
            'completed_orders' => (int) ($row->completed_orders ?? 0),
            'pending_orders' => (int) ($row->pending_orders ?? 0),
            'failed_orders' => (int) ($row->failed_orders ?? 0),
            'cancelled_orders' => (int) ($row->cancelled_orders ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchCollectedOrderFinancials(string $startUtc, string $endUtc, string $defaultCurrency, ?string $currencyFilter): array
    {
        $currencyExpr = $this->orderCurrencySubquery($defaultCurrency);

        $query = $this->baseCollectedOrdersQuery($startUtc, $endUtc)
            ->selectRaw("{$currencyExpr} as currency")
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('COALESCE(SUM(orders.subtotal), 0) as gross_sales')
            ->selectRaw('COALESCE(SUM(orders.discount), 0) as discounts')
            ->selectRaw('COALESCE(SUM(orders.shipping), 0) as shipping_collected')
            ->selectRaw('COALESCE(SUM(orders.tax), 0) as tax_collected')
            ->selectRaw('COALESCE(SUM(orders.total), 0) as gross_collected_total')
            ->groupByRaw($currencyExpr);

        if ($currencyFilter) {
            $query->having('currency', '=', $currencyFilter);
        }

        return $query->get()->map(fn ($r) => (array) $r)->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchProcessedRefunds(string $startUtc, string $endUtc, string $defaultCurrency, ?string $currencyFilter): array
    {
        $currencyExpr = "COALESCE(UPPER(payments.currency), '{$defaultCurrency}')";

        $query = DB::table('refunds')
            ->join('orders', 'orders.id', '=', 'refunds.order_id')
            ->leftJoin('payments', 'payments.id', '=', 'refunds.payment_id')
            ->whereNull('orders.deleted_at')
            ->whereNotExists(function (Builder $sub) {
                $sub->selectRaw('1')
                    ->from('payments as tp')
                    ->whereColumn('tp.order_id', 'orders.id')
                    ->where('tp.is_test', true);
            })
            ->where('refunds.status', 'processed')
            ->whereRaw('COALESCE(refunds.processed_at, refunds.created_at) BETWEEN ? AND ?', [$startUtc, $endUtc])
            ->selectRaw("{$currencyExpr} as currency")
            ->selectRaw('COALESCE(SUM(refunds.amount), 0) as refund_totals')
            ->groupByRaw($currencyExpr);

        if ($currencyFilter) {
            $query->having('currency', '=', $currencyFilter);
        }

        return $query->get()->map(fn ($r) => (array) $r)->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchDailyCollectedOrders(string $startUtc, string $endUtc, string $defaultCurrency, ?string $currencyFilter): array
    {
        $currencyExpr = $this->orderCurrencySubquery($defaultCurrency);

        $query = $this->baseCollectedOrdersQuery($startUtc, $endUtc)
            ->selectRaw("orders.created_at as utc_timestamp")
            ->selectRaw("{$currencyExpr} as currency")
            ->selectRaw('orders.subtotal')
            ->selectRaw('orders.discount');

        if ($currencyFilter) {
            $query->whereRaw("{$currencyExpr} = ?", [$currencyFilter]);
        }

        return $query->get()->map(fn ($r) => (array) $r)->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchDailyProcessedRefunds(string $startUtc, string $endUtc, string $defaultCurrency, ?string $currencyFilter): array
    {
        $currencyExpr = "COALESCE(UPPER(payments.currency), '{$defaultCurrency}')";

        $query = DB::table('refunds')
            ->join('orders', 'orders.id', '=', 'refunds.order_id')
            ->leftJoin('payments', 'payments.id', '=', 'refunds.payment_id')
            ->whereNull('orders.deleted_at')
            ->whereNotExists(function (Builder $sub) {
                $sub->selectRaw('1')
                    ->from('payments as tp')
                    ->whereColumn('tp.order_id', 'orders.id')
                    ->where('tp.is_test', true);
            })
            ->where('refunds.status', 'processed')
            ->whereRaw('COALESCE(refunds.processed_at, refunds.created_at) BETWEEN ? AND ?', [$startUtc, $endUtc])
            ->selectRaw('COALESCE(refunds.processed_at, refunds.created_at) as utc_timestamp')
            ->selectRaw("{$currencyExpr} as currency")
            ->selectRaw('refunds.amount');

        if ($currencyFilter) {
            $query->whereRaw("{$currencyExpr} = ?", [$currencyFilter]);
        }

        return $query->get()->map(fn ($r) => (array) $r)->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchTopProducts(string $startUtc, string $endUtc, string $defaultCurrency, ?string $currencyFilter, int $limit = 20): array
    {
        $currencyExpr = $this->orderCurrencySubquery($defaultCurrency);

        $query = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->where('orders.status', '!=', OrderStatus::CANCELLED->value)
            ->whereIn('orders.payment_status', self::collectedPaymentStatuses())
            ->whereBetween('orders.created_at', [$startUtc, $endUtc])
            ->whereNotExists(function (Builder $sub) {
                $sub->selectRaw('1')
                    ->from('payments as tp')
                    ->whereColumn('tp.order_id', 'orders.id')
                    ->where('tp.is_test', true);
            })
            ->selectRaw("{$currencyExpr} as currency")
            ->selectRaw('order_items.product_id')
            ->selectRaw('MAX(order_items.product_name) as product_name')
            ->selectRaw('MAX(order_items.product_sku) as product_sku')
            ->selectRaw('SUM(order_items.quantity) as units_sold')
            ->selectRaw('ROUND(SUM(order_items.subtotal), 2) as gross_sales')
            ->selectRaw('ROUND(SUM(order_items.discount_amount), 2) as discounts')
            ->selectRaw('ROUND(SUM(order_items.subtotal - order_items.discount_amount), 2) as net_sales')
            ->groupByRaw("{$currencyExpr}, order_items.product_id")
            ->orderByDesc('net_sales')
            ->limit($limit);

        if ($currencyFilter) {
            $query->having('currency', '=', $currencyFilter);
        }

        return $query->get()->map(fn ($r) => (array) $r)->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchSalesByCategory(string $startUtc, string $endUtc, string $defaultCurrency, ?string $currencyFilter): array
    {
        $currencyExpr = $this->orderCurrencySubquery($defaultCurrency);

        $query = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereNull('orders.deleted_at')
            ->where('orders.status', '!=', OrderStatus::CANCELLED->value)
            ->whereIn('orders.payment_status', self::collectedPaymentStatuses())
            ->whereBetween('orders.created_at', [$startUtc, $endUtc])
            ->whereNotExists(function (Builder $sub) {
                $sub->selectRaw('1')
                    ->from('payments as tp')
                    ->whereColumn('tp.order_id', 'orders.id')
                    ->where('tp.is_test', true);
            })
            ->selectRaw("{$currencyExpr} as currency")
            ->selectRaw("COALESCE(categories.name, 'Uncategorized') as category_name")
            ->selectRaw('SUM(order_items.quantity) as units_sold')
            ->selectRaw('ROUND(SUM(order_items.subtotal), 2) as gross_sales')
            ->selectRaw('ROUND(SUM(order_items.discount_amount), 2) as discounts')
            ->selectRaw('ROUND(SUM(order_items.subtotal - order_items.discount_amount), 2) as net_sales')
            ->groupByRaw("{$currencyExpr}, COALESCE(categories.name, 'Uncategorized')")
            ->orderByDesc('net_sales');

        if ($currencyFilter) {
            $query->having('currency', '=', $currencyFilter);
        }

        return $query->get()->map(fn ($r) => (array) $r)->all();
    }

    /**
     * @return array{total: int, daily: array<int, array{date: string, new_customers: int}>}
     */
    private function fetchNewCustomersOverTime(string $startUtc, string $endUtc, string $timezone): array
    {
        $timestamps = DB::table('users')
            ->join('role_user', 'role_user.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.slug', 'customer')
            ->whereBetween('users.created_at', [$startUtc, $endUtc])
            ->distinct()
            ->pluck('users.created_at', 'users.id');

        $dailyCounts = [];
        foreach ($timestamps as $utcTs) {
            $localDate = self::utcTimestampToLocalDate((string) $utcTs, $timezone);
            $dailyCounts[$localDate] = ($dailyCounts[$localDate] ?? 0) + 1;
        }

        ksort($dailyCounts);

        $daily = [];
        foreach ($dailyCounts as $date => $count) {
            $daily[] = [
                'date' => $date,
                'new_customers' => $count,
            ];
        }

        return [
            'total' => count($timestamps),
            'daily' => $daily,
        ];
    }

    private function baseRealOrdersQuery(string $startUtc, string $endUtc): Builder
    {
        return DB::table('orders')
            ->whereNull('orders.deleted_at')
            ->whereBetween('orders.created_at', [$startUtc, $endUtc])
            ->whereNotExists(function (Builder $sub) {
                $sub->selectRaw('1')
                    ->from('payments as tp')
                    ->whereColumn('tp.order_id', 'orders.id')
                    ->where('tp.is_test', true);
            });
    }

    private function baseCollectedOrdersQuery(string $startUtc, string $endUtc): Builder
    {
        return $this->baseRealOrdersQuery($startUtc, $endUtc)
            ->where('orders.status', '!=', OrderStatus::CANCELLED->value)
            ->whereIn('orders.payment_status', self::collectedPaymentStatuses());
    }

    private function orderCurrencySubquery(string $defaultCurrency): string
    {
        $safeDefault = preg_replace('/[^A-Z0-9]/', '', strtoupper($defaultCurrency)) ?: 'USD';

        return "COALESCE((SELECT UPPER(p.currency) FROM payments p WHERE p.order_id = orders.id ORDER BY p.id DESC LIMIT 1), '{$safeDefault}')";
    }
}
