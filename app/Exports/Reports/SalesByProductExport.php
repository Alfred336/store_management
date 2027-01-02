<?php

namespace App\Exports\Reports;

use App\Services\Reports\SalesByProductService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SalesByProductExport implements FromCollection, WithHeadings, WithMapping
{
    /**
     * @param  list<int>|null  $allowedIds
     */
    public function __construct(
        private readonly string $dateFrom,
        private readonly string $dateTo,
        private readonly ?int $locationId = null,
        private readonly ?int $categoryId = null,
        private readonly string $rankBy = 'revenue',
        private readonly ?array $allowedIds = null,
    ) {}

    /** @return Collection<int, \stdClass> */
    public function collection(): Collection
    {
        $service = app(SalesByProductService::class);
        $result = $service->get(
            Carbon::parse($this->dateFrom)->startOfDay(),
            Carbon::parse($this->dateTo)->endOfDay(),
            $this->locationId,
            $this->categoryId,
            $this->rankBy,
            $this->allowedIds,
        );

        return $result['rows'];
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return ['rank', 'product', 'sku', 'category', 'qty_sold', 'revenue', 'invoice_count', 'avg_price', 'share_pct'];
    }

    /** @param \stdClass $row */
    public function map($row): array
    {
        return [
            (int) $row->rank,
            (string) $row->product_name,
            (string) ($row->sku ?? ''),
            (string) $row->category_name,
            number_format((float) $row->qty_sold, 3, '.', ''),
            number_format((float) $row->revenue, 2, '.', ''),
            (int) $row->invoice_count,
            number_format((float) $row->avg_price, 2, '.', ''),
            (string) $row->share_pct,
        ];
    }
}
