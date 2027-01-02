<?php

namespace App\Services\Reports;

use App\Enums\InvoiceStatus;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sales by Product report.
 *
 * Returns all posted invoice lines grouped by product for the given period,
 * ranked by quantity or revenue. Respects location access via $allowedIds.
 *
 * qty_sold  = SUM(base_quantity) – always in the product's base unit.
 * revenue   = SUM(line_total).
 * share_pct = row revenue / total revenue × 100.
 */
class SalesByProductService
{
    /** @return list<string> */
    private static function posted(): array
    {
        return [
            InvoiceStatus::Issued->value,
            InvoiceStatus::PartiallyPaid->value,
            InvoiceStatus::Paid->value,
        ];
    }

    /**
     * Main ranking query.
     *
     * @param  list<int>|null  $allowedIds
     * @return array{rows: Collection<int, \stdClass>, totals: array{qty_sold: string, revenue: string, invoice_count: int}, topChart: array{labels: array<int, string>, datasets: array<int, array<string, mixed>>}}
     */
    public function get(
        Carbon $from,
        Carbon $to,
        ?int $locationId = null,
        ?int $categoryId = null,
        string $rankBy = 'revenue',
        ?array $allowedIds = null,
    ): array {
        $orderCol = $rankBy === 'qty' ? 'qty_sold' : 'revenue';

        $query = DB::table('invoice_items')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->join('products', 'products.id', '=', 'invoice_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('invoices.status', self::posted())
            ->whereNotNull('invoices.issued_at')
            ->whereBetween(DB::raw("DATE(invoices.issued_at AT TIME ZONE 'UTC')"), [$from->toDateString(), $to->toDateString()])
            ->when($locationId !== null, fn ($q) => $q->where('invoices.location_id', $locationId))
            ->when($categoryId !== null, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($allowedIds !== null, function ($q) use ($allowedIds): void {
                empty($allowedIds)
                    ? $q->whereRaw('1 = 0')
                    : $q->whereIn('invoices.location_id', $allowedIds);
            })
            ->select([
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                DB::raw("COALESCE(categories.name, '—') as category_name"),
                DB::raw('SUM(invoice_items.base_quantity) as qty_sold'),
                DB::raw('SUM(invoice_items.line_total) as revenue'),
                DB::raw('COUNT(DISTINCT invoice_items.invoice_id) as invoice_count'),
            ])
            ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
            ->orderByDesc($orderCol);

        $rows = $query->get();

        $totalRevenue = $rows->sum('revenue');

        // Add rank, avg_price, share_pct
        $rows = $rows->values()->map(function (\stdClass $row, int $i) use ($totalRevenue): \stdClass {
            $row->rank = $i + 1;
            $row->qty_sold = (string) $row->qty_sold;
            $row->revenue = (string) $row->revenue;
            $row->invoice_count = (int) $row->invoice_count;
            $row->avg_price = $row->qty_sold > 0
                ? number_format((float) $row->revenue / (float) $row->qty_sold, 2, '.', '')
                : '0.00';
            $row->share_pct = $totalRevenue > 0
                ? number_format(((float) $row->revenue / (float) $totalRevenue) * 100, 1)
                : '0.0';

            return $row;
        });

        $totals = [
            'qty_sold' => number_format((float) $rows->sum('qty_sold'), 2, '.', ''),
            'revenue' => number_format((float) $rows->sum('revenue'), 2, '.', ''),
            'invoice_count' => (int) $rows->sum('invoice_count'),
        ];

        // Top-10 bar chart
        $top10 = $rows->take(10);
        $topChart = [
            'labels' => array_values(array_map('strval', $top10->pluck('product_name')->all())),
            'datasets' => [[
                'label' => $rankBy === 'qty' ? 'Qty Sold' : 'Revenue',
                'data' => $top10->map(fn ($r) => $rankBy === 'qty' ? (float) $r->qty_sold : (float) $r->revenue)->all(),
            ]],
        ];

        return compact('rows', 'totals', 'topChart');
    }

    /**
     * Daily trend for a single product (last 30 points or the filtered period).
     *
     * @param  list<int>|null  $allowedIds
     * @return array{labels: list<string>, series: list<float>}
     */
    public function dailyForProduct(
        int $productId,
        Carbon $from,
        Carbon $to,
        ?int $locationId = null,
        ?array $allowedIds = null,
    ): array {
        $rows = DB::table('invoice_items')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->whereIn('invoices.status', self::posted())
            ->where('invoice_items.product_id', $productId)
            ->whereNotNull('invoices.issued_at')
            ->whereBetween(DB::raw("DATE(invoices.issued_at AT TIME ZONE 'UTC')"), [$from->toDateString(), $to->toDateString()])
            ->when($locationId !== null, fn ($q) => $q->where('invoices.location_id', $locationId))
            ->when($allowedIds !== null, function ($q) use ($allowedIds): void {
                empty($allowedIds)
                    ? $q->whereRaw('1 = 0')
                    : $q->whereIn('invoices.location_id', $allowedIds);
            })
            ->selectRaw("DATE(invoices.issued_at AT TIME ZONE 'UTC') as day, SUM(invoice_items.line_total) as revenue")
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        // Zero-fill every day in range
        $labels = [];
        $series = [];
        $cursor = $from->copy()->startOfDay();
        $end = $to->copy()->endOfDay();

        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $labels[] = $cursor->format('d M');
            $series[] = isset($rows[$key]) ? (float) $rows[$key]->revenue : 0.0;
            $cursor->addDay();
        }

        return compact('labels', 'series');
    }
}
