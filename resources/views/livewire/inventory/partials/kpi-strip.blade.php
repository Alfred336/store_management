<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card
        label="Out of Stock"
        :value="number_format($moduleKpis['out_of_stock'])"
        icon="x-circle"
        :color="$moduleKpis['out_of_stock'] > 0 ? 'red' : 'default'"
    />
    <x-stat-card
        label="Low Stock"
        :value="number_format($moduleKpis['low_stock'])"
        icon="exclamation-triangle"
        :color="$moduleKpis['low_stock'] > 0 ? 'amber' : 'default'"
    />
    <x-stat-card
        label="Expiring (30 days)"
        :value="number_format($moduleKpis['expiring_30'])"
        icon="clock"
        :color="$moduleKpis['expiring_30'] > 0 ? 'amber' : 'default'"
    />
    <x-stat-card
        label="Expired Batches"
        :value="number_format($moduleKpis['expired'])"
        icon="archive-box-x-mark"
        :color="$moduleKpis['expired'] > 0 ? 'red' : 'default'"
    />
</div>
