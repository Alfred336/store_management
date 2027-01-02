@include('reports.pdf.partials.header')

<table class="data">
    <thead>
        <tr>
            <th>#</th>
            <th>Product</th>
            <th>SKU</th>
            <th>Category</th>
            <th class="text-right">Qty Sold</th>
            <th class="text-right">Revenue</th>
            <th class="text-right">Sales</th>
            <th class="text-right">Avg Price</th>
            <th class="text-right">Share %</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                <td>{{ $row->rank }}</td>
                <td>{{ $row->product_name }}</td>
                <td>{{ $row->sku ?? '—' }}</td>
                <td>{{ $row->category_name }}</td>
                <td class="text-right">{{ number_format((float) $row->qty_sold, 2) }}</td>
                <td class="text-right">{{ number_format((float) $row->revenue) }}</td>
                <td class="text-right">{{ number_format($row->invoice_count) }}</td>
                <td class="text-right">{{ number_format((float) $row->avg_price) }}</td>
                <td class="text-right">{{ $row->share_pct }}%</td>
            </tr>
        @empty
            <tr><td colspan="9" style="text-align:center;color:#999;">No data.</td></tr>
        @endforelse
        @if ($rows->isNotEmpty())
            <tr class="total">
                <td colspan="4">Totals</td>
                <td class="text-right">{{ number_format((float) $totals['qty_sold'], 2) }}</td>
                <td class="text-right">{{ number_format((float) $totals['revenue']) }}</td>
                <td class="text-right">{{ number_format($totals['invoice_count']) }}</td>
                <td colspan="2"></td>
            </tr>
        @endif
    </tbody>
</table>

@include('reports.pdf.partials.footer')
