<div class="grid gap-4 sm:grid-cols-3">
    <x-stat-card
        label="Received This Month"
        :value="'TZS '.number_format((float) $moduleKpis['received_month'])"
        icon="banknotes"
        color="emerald"
    />
    <x-stat-card
        label="Top Method"
        :value="$moduleKpis['top_method']"
        icon="credit-card"
        color="blue"
    />
    <x-stat-card
        label="Reversed This Month"
        :value="number_format($moduleKpis['reversed_month'])"
        icon="arrow-uturn-left"
        :color="$moduleKpis['reversed_month'] > 0 ? 'amber' : 'default'"
    />
</div>
