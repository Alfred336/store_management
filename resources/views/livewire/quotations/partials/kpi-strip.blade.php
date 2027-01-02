<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card
        label="Open Quotations"
        :value="number_format($moduleKpis['open_count'])"
        icon="document-magnifying-glass"
        color="blue"
    />
    <x-stat-card
        label="Open Value"
        :value="'TZS '.number_format((float) $moduleKpis['open_value'])"
        icon="banknotes"
        color="blue"
    />
    <x-stat-card
        label="Conversion Rate"
        :value="$moduleKpis['conversion_rate'].'%'"
        icon="arrow-trending-up"
        color="emerald"
    />
    <x-stat-card
        label="Expired"
        :value="number_format($moduleKpis['expired_count'])"
        icon="clock"
        :color="$moduleKpis['expired_count'] > 0 ? 'amber' : 'default'"
    />
</div>
