<?php

namespace App\Livewire\Reports\Products;

use App\Exports\Reports\SalesByProductExport;
use App\Models\Category;
use App\Services\Access\LocationAccess;
use App\Services\Reports\SalesByProductService;
use Carbon\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Maatwebsite\Excel\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Title('Sales by Product')]
class Index extends Component
{
    public string $dateFrom = '';

    public string $dateTo = '';

    public string $locationFilter = '';

    public string $categoryFilter = '';

    public string $rankBy = 'revenue'; // 'revenue' | 'qty'

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('reports.view'), 403);

        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->endOfMonth()->toDateString();
    }

    public function exportXlsx(): BinaryFileResponse
    {
        abort_unless(auth()->user()?->can('reports.export'), 403);

        $allowedIds = app(LocationAccess::class)->allowedLocationIds(auth()->user());

        return \Maatwebsite\Excel\Facades\Excel::download(
            new SalesByProductExport(
                $this->dateFrom,
                $this->dateTo,
                $this->locationFilter !== '' ? (int) $this->locationFilter : null,
                $this->categoryFilter !== '' ? (int) $this->categoryFilter : null,
                $this->rankBy,
                $allowedIds,
            ),
            'sales-by-product.xlsx',
            Excel::XLSX
        );
    }

    public function exportCsv(): BinaryFileResponse
    {
        abort_unless(auth()->user()?->can('reports.export'), 403);

        $allowedIds = app(LocationAccess::class)->allowedLocationIds(auth()->user());

        return \Maatwebsite\Excel\Facades\Excel::download(
            new SalesByProductExport(
                $this->dateFrom,
                $this->dateTo,
                $this->locationFilter !== '' ? (int) $this->locationFilter : null,
                $this->categoryFilter !== '' ? (int) $this->categoryFilter : null,
                $this->rankBy,
                $allowedIds,
            ),
            'sales-by-product.csv',
            Excel::CSV
        );
    }

    public function render(SalesByProductService $service): View
    {
        abort_unless(auth()->user()?->can('reports.view'), 403);

        $access = app(LocationAccess::class);
        $allowedIds = $access->allowedLocationIds(auth()->user());
        $locations = $access->allowedLocations(auth()->user());
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        $from = Carbon::parse($this->dateFrom)->startOfDay();
        $to = Carbon::parse($this->dateTo)->endOfDay();
        $locId = $this->locationFilter !== '' ? (int) $this->locationFilter : null;
        $catId = $this->categoryFilter !== '' ? (int) $this->categoryFilter : null;
        $rankBy = in_array($this->rankBy, ['revenue', 'qty'], true) ? $this->rankBy : 'revenue';

        $result = $service->get($from, $to, $locId, $catId, $rankBy, $allowedIds);

        return view('livewire.reports.products.index', [
            'rows' => $result['rows'],
            'totals' => $result['totals'],
            'topChart' => $result['topChart'],
            'locations' => $locations,
            'categories' => $categories,
        ]);
    }
}
