<?php

use App\Livewire\Products\Index as ProductsIndex;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Location;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Services\Dashboard\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

// ─── Helpers ──────────────────────────────────────────────────────────────────

function sparkSetup(): array
{
    $unit = Unit::forceCreate(['name' => 'pc '.Str::random(4), 'abbreviation' => 'pc']);
    $category = Category::forceCreate(['name' => 'Cat '.Str::random(4)]);
    $product = Product::forceCreate([
        'sku' => 'SK-'.Str::upper(Str::random(6)),
        'name' => 'Prod '.Str::random(4),
        'base_unit_id' => $unit->id,
        'category_id' => $category->id,
        'reorder_level' => 0,
        'track_batches' => false,
        'is_active' => true,
    ]);
    $location = Location::forceCreate(['name' => 'Loc '.Str::random(4), 'type' => 'warehouse', 'is_active' => true]);
    $customer = Customer::forceCreate([
        'code' => 'CU-'.Str::upper(Str::random(6)),
        'name' => 'Cust '.Str::random(4),
        'email' => Str::random(6).'@example.com',
    ]);

    return compact('unit', 'category', 'product', 'location', 'customer');
}

function sparkInvoice(array $setup, string $issuedAt, int $total = 100000, ?int $locationId = null): Invoice
{
    $inv = Invoice::forceCreate([
        'number' => 'SP-'.Str::upper(Str::random(8)),
        'channel' => 'invoice',
        'status' => 'issued',
        'customer_id' => $setup['customer']->id,
        'location_id' => $locationId ?? $setup['location']->id,
        'issue_date' => Carbon::parse($issuedAt)->toDateString(),
        'due_date' => Carbon::parse($issuedAt)->addDays(30)->toDateString(),
        'currency' => 'TZS',
        'prices_include_tax' => false,
        'subtotal' => (string) $total,
        'discount_total' => '0.00',
        'tax_total' => '0.00',
        'total' => (string) $total,
        'amount_paid' => '0.00',
        'issued_at' => $issuedAt,
        'idempotency_key' => Str::uuid()->toString(),
    ]);

    InvoiceItem::forceCreate([
        'invoice_id' => $inv->id,
        'product_id' => $setup['product']->id,
        'description' => 'Item',
        'unit_id' => $setup['unit']->id,
        'quantity' => '1.000',
        'base_quantity' => '1.000',
        'unit_price' => (string) $total,
        'discount_amount' => '0.00',
        'tax_type' => 'none',
        'tax_rate' => '0.00',
        'line_tax' => '0.00',
        'line_total' => (string) $total,
    ]);

    return $inv;
}

// ─── Sparkline tests ──────────────────────────────────────────────────────────

test('sparklineSales returns a series with one value per day', function (): void {
    $setup = sparkSetup();
    Cache::flush();

    // Create invoices on specific days within the last 5 days
    $today = Carbon::today();
    $minus2 = $today->copy()->subDays(2);
    $minus4 = $today->copy()->subDays(4);

    sparkInvoice($setup, $today->copy()->setTime(10, 0)->toDateTimeString(), 50000);
    sparkInvoice($setup, $minus2->copy()->setTime(10, 0)->toDateTimeString(), 30000);
    sparkInvoice($setup, $minus4->copy()->setTime(10, 0)->toDateTimeString(), 20000);

    $svc = app(DashboardService::class);
    $result = $svc->sparklineSales(5, null, null);

    expect($result)->toHaveKeys(['labels', 'series']);
    expect($result['series'])->toHaveCount(5);
    expect(array_sum($result['series']))->toBeGreaterThan(0);
});

test('sparklineSales zero fills days with no sales', function (): void {
    $setup = sparkSetup();
    Cache::flush();

    // Only one invoice today; the rest of the 7-day window should be 0
    sparkInvoice($setup, Carbon::today()->setTime(10, 0)->toDateTimeString());

    $result = app(DashboardService::class)->sparklineSales(7, null, null);

    expect($result['series'])->toHaveCount(7);
    // Last element (today) > 0
    expect(end($result['series']))->toBeGreaterThan(0);
    // Days before today should be 0 (since we only created today's invoice)
    expect($result['series'][0])->toBe(0.0);
});

test('sparklineSales respects location allowedIds', function (): void {
    $setup = sparkSetup();
    $otherLoc = Location::forceCreate(['name' => 'Other '.Str::random(4), 'type' => 'warehouse', 'is_active' => true]);
    Cache::flush();

    // Invoice at our location
    sparkInvoice($setup, Carbon::today()->setTime(10, 0)->toDateTimeString(), 100000, $setup['location']->id);
    // Invoice at other location
    sparkInvoice($setup, Carbon::today()->setTime(10, 0)->toDateTimeString(), 50000, $otherLoc->id);

    $svc = app(DashboardService::class);

    // Restrict to our location only
    $result = $svc->sparklineSales(1, null, [$setup['location']->id]);
    expect(end($result['series']))->toBe(100000.0);

    Cache::flush();
    // Restrict to other location only
    $result2 = $svc->sparklineSales(1, null, [$otherLoc->id]);
    expect(end($result2['series']))->toBe(50000.0);
});

test('sparklinePayments sums payment amounts by day', function (): void {
    $setup = sparkSetup();
    $cashier = User::factory()->create();
    Cache::flush();

    $invoice = sparkInvoice($setup, Carbon::today()->setTime(10, 0)->toDateTimeString(), 200000);

    Payment::forceCreate([
        'number' => 'PAY-'.Str::upper(Str::random(8)),
        'customer_id' => $setup['customer']->id,
        'location_id' => $setup['location']->id,
        'amount' => '200000.00',
        'method' => 'cash',
        'status' => 'active',
        'received_at' => Carbon::today()->setTime(11, 0)->toDateTimeString(),
        'received_by' => $cashier->id,
        'idempotency_key' => Str::uuid()->toString(),
    ]);

    $result = app(DashboardService::class)->sparklinePayments(1, null, null);

    expect($result['series'])->toHaveCount(1);
    expect(end($result['series']))->toBe(200000.0);
});

// ─── Module KPI strips: basic coverage ────────────────────────────────────────

test('productKpis returns active product count', function (): void {
    sparkSetup();
    Cache::flush();

    // $setup['product'] is active
    $kpis = app(DashboardService::class)->productKpis(null);

    expect($kpis['active'])->toBeGreaterThanOrEqual(1);
    expect($kpis)->toHaveKeys(['active', 'out_of_stock', 'low_stock', 'stock_value']);
});

test('customerKpis returns active customer count', function (): void {
    sparkSetup();
    Cache::flush();

    $kpis = app(DashboardService::class)->customerKpis(null);

    expect($kpis['active'])->toBeGreaterThanOrEqual(1);
    expect($kpis)->toHaveKeys(['active', 'with_balance', 'total_receivables', 'overdue_count']);
});

test('invoiceModuleKpis counts this month issued invoices', function (): void {
    $setup = sparkSetup();
    Cache::flush();

    $monthStart = Carbon::now()->startOfMonth()->setTime(10, 0)->toDateTimeString();

    sparkInvoice($setup, $monthStart);
    sparkInvoice($setup, $monthStart);

    $kpis = app(DashboardService::class)->invoiceModuleKpis(null);

    expect($kpis['issued_month'])->toBeGreaterThanOrEqual(2);
    expect($kpis)->toHaveKeys(['issued_month', 'value_month', 'unpaid_count', 'overdue_count']);
});

test('paymentModuleKpis sums received_month', function (): void {
    $setup = sparkSetup();
    $cashier = User::factory()->create();
    Cache::flush();

    $invoice = sparkInvoice($setup, Carbon::now()->startOfMonth()->setTime(10, 0)->toDateTimeString(), 300000);

    Payment::forceCreate([
        'number' => 'P2-'.Str::upper(Str::random(8)),
        'customer_id' => $setup['customer']->id,
        'location_id' => $setup['location']->id,
        'amount' => '300000.00',
        'method' => 'cash',
        'status' => 'active',
        'received_at' => Carbon::now()->startOfMonth()->setTime(11, 0)->toDateTimeString(),
        'received_by' => $cashier->id,
        'idempotency_key' => Str::uuid()->toString(),
    ]);

    $kpis = app(DashboardService::class)->paymentModuleKpis(null);

    expect((float) str_replace(',', '', $kpis['received_month']))->toBeGreaterThanOrEqual(300000.0);
    expect($kpis)->toHaveKeys(['received_month', 'top_method', 'reversed_month']);
});

test('module kpi strips hidden when user lacks permission', function (): void {
    $user = User::factory()->create();
    Permission::findOrCreate('products.view', 'web');
    // User has NO products permission — component should abort 403

    Livewire::actingAs($user)->test(ProductsIndex::class)->assertStatus(403);
});
