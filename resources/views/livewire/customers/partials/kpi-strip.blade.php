<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card
        label="Active Customers"
        :value="number_format($moduleKpis['active'])"
        icon="users"
        color="emerald"
    />
    <x-stat-card
        label="With Outstanding Balance"
        :value="number_format($moduleKpis['with_balance'])"
        icon="document-text"
        color="blue"
    />
    <x-stat-card
        label="Total Receivables"
        :value="'TZS '.number_format((float) $moduleKpis['total_receivables'])"
        icon="banknotes"
        color="blue"
    />
    <x-stat-card
        label="Customers Overdue"
        :value="number_format($moduleKpis['overdue_count'])"
        icon="exclamation-triangle"
        :color="$moduleKpis['overdue_count'] > 0 ? 'red' : 'default'"
    />
</div>
