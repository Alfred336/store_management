<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card
        label="Issued This Month"
        :value="number_format($moduleKpis['issued_month'])"
        icon="document-check"
        color="emerald"
    />
    <x-stat-card
        label="Value This Month"
        :value="'TZS '.number_format((float) $moduleKpis['value_month'])"
        icon="banknotes"
        color="emerald"
    />
    <x-stat-card
        label="Unpaid Invoices"
        :value="number_format($moduleKpis['unpaid_count'])"
        icon="document-text"
        :color="$moduleKpis['unpaid_count'] > 0 ? 'amber' : 'default'"
    />
    <x-stat-card
        label="Overdue"
        :value="number_format($moduleKpis['overdue_count'])"
        icon="exclamation-triangle"
        :color="$moduleKpis['overdue_count'] > 0 ? 'red' : 'default'"
    />
</div>
