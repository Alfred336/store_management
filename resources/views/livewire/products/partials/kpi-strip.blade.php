<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card
        label="Active Products"
        :value="number_format($moduleKpis['active'])"
        icon="tag"
        color="emerald"
    />
    <x-stat-card
        label="Out of Stock"
        :value="number_format($moduleKpis['out_of_stock'])"
        icon="x-circle"
        :color="$moduleKpis['out_of_stock'] > 0 ? 'red' : 'default'"
        :href="auth()->user()?->can('inventory.view') ? route('inventory.index') : null"
    />
    <x-stat-card
        label="Low Stock"
        :value="number_format($moduleKpis['low_stock'])"
        icon="exclamation-triangle"
        :color="$moduleKpis['low_stock'] > 0 ? 'amber' : 'default'"
        :href="auth()->user()?->can('inventory.view') ? route('inventory.index') : null"
    />
    <x-stat-card
        label="Stock Value"
        :value="'TZS '.number_format((float) $moduleKpis['stock_value'])"
        icon="banknotes"
        color="blue"
    />
</div>
