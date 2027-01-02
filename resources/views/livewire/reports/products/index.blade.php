<div class="mx-auto w-full max-w-7xl space-y-6 p-6 lg:p-10">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Sales by Product</flux:heading>
            <flux:subheading>Revenue and quantity sold per product for the selected period.</flux:subheading>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('reports.export')
                <flux:button size="sm" icon="arrow-down-tray" wire:click="exportXlsx">Excel</flux:button>
                <flux:button size="sm" icon="arrow-down-tray" wire:click="exportCsv">CSV</flux:button>
            @endcan
            <flux:button
                size="sm"
                icon="document-arrow-down"
                :href="route('reports.pdf', ['report' => 'sales-by-product', 'dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'locationId' => $locationFilter, 'categoryId' => $categoryFilter, 'rankBy' => $rankBy])"
                target="_blank"
            >PDF</flux:button>
        </div>
    </div>

    {{-- Filters --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <flux:input wire:model.live="dateFrom" label="From date" type="date" />
        <flux:input wire:model.live="dateTo" label="To date" type="date" />
        <flux:select wire:model.live="locationFilter" label="Location">
            <option value="">All locations</option>
            @foreach ($locations as $location)
                <option value="{{ $location->id }}">{{ $location->name }}</option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="categoryFilter" label="Category">
            <option value="">All categories</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="rankBy" label="Rank by">
            <option value="revenue">Revenue</option>
            <option value="qty">Quantity sold</option>
        </flux:select>
    </div>

    {{-- Top-10 bar chart --}}
    @if($rows->isNotEmpty())
        <x-card title="Top 10 Products" :padding="false">
            <div class="p-4">
                <x-chart
                    type="bar"
                    :chart-data="$topChart"
                    height="220"
                />
            </div>
        </x-card>
    @endif

    {{-- Table --}}
    <x-card :padding="false">
        <x-data-table>
            <x-slot name="head">
                <th class="px-4 py-3 text-right w-10">#</th>
                <th class="px-4 py-3">Product</th>
                <th class="px-4 py-3">SKU</th>
                <th class="px-4 py-3">Category</th>
                <th class="px-4 py-3 text-right">Qty Sold</th>
                <th class="px-4 py-3 text-right">Revenue</th>
                <th class="px-4 py-3 text-right">Sales</th>
                <th class="px-4 py-3 text-right">Avg Price</th>
                <th class="px-4 py-3 text-right">Share</th>
            </x-slot>

            @forelse ($rows as $row)
                <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                    <td class="px-4 py-3 text-right tabular-nums text-zinc-400 dark:text-zinc-500">{{ $row->rank }}</td>
                    <td class="px-4 py-3 font-medium text-zinc-900 dark:text-white">{{ $row->product_name }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-zinc-500 dark:text-zinc-400">{{ $row->sku ?? '—' }}</td>
                    <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $row->category_name }}</td>
                    <td class="px-4 py-3 text-right tabular-nums text-zinc-700 dark:text-zinc-200">{{ number_format((float) $row->qty_sold, 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums text-zinc-700 dark:text-zinc-200">TZS {{ number_format((float) $row->revenue) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums text-zinc-500 dark:text-zinc-400">{{ number_format($row->invoice_count) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums text-zinc-500 dark:text-zinc-400">TZS {{ number_format((float) $row->avg_price) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        <div class="flex items-center justify-end gap-2">
                            <div class="h-1.5 w-16 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-700">
                                <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, (float) $row->share_pct) }}%"></div>
                            </div>
                            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $row->share_pct }}%</span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-4 py-10 text-center text-zinc-400">
                        No sales found for the selected period.
                    </td>
                </tr>
            @endforelse

            @if($rows->isNotEmpty())
                <tr class="bg-zinc-50 font-semibold dark:bg-zinc-800">
                    <td class="px-4 py-3" colspan="4">Totals</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $totals['qty_sold'], 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">TZS {{ number_format((float) $totals['revenue']) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($totals['invoice_count']) }}</td>
                    <td class="px-4 py-3" colspan="2"></td>
                </tr>
            @endif
        </x-data-table>
    </x-card>
</div>
