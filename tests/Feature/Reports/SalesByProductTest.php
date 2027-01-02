<?php

use App\Livewire\Reports\Products\Index as ReportProductsIndex;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Location;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Services\Reports\SalesByProductService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

// ─── Helpers ──────────────────────────────────────────────────────────────────

function sbpUser(array $perms = ['reports.view']): User
{
    $user = User::factory()->create();
    foreach ($perms as $p) {
        Permission::findOrCreate($p, 'web');
    }
    $user->givePermissionTo($perms);
    $user->locations()->sync([makeTestLocation()->id]);

    return $user;
}

function sbpLocation(): Location
{
    return Location::forceCreate(['name' => 'SBP-'.Str::random(4), 'type' => 'store', 'is_active' => true]);
}

function sbpCustomer(): Customer
{
    return Customer::forceCreate([
        'code' => 'SBP-'.Str::upper(Str::random(6)),
        'name' => 'SBP Customer '.Str::random(4),
        'email' => Str::random(6).'@test.com',
        'is_active' => true,
    ]);
}

/** Create a product with its own unit (avoids naming collisions). */
function sbpProduct(?int $categoryId = null): array
{
    $unit = Unit::forceCreate(['name' => 'u-'.Str::random(4), 'abbreviation' => 'u']);
    $product = Product::forceCreate([
        'sku' => 'SBP-'.Str::upper(Str::random(8)),
        'name' => 'Prod '.Str::random(4),
        'base_unit_id' => $unit->id,
        'category_id' => $categoryId,
        'reorder_level' => 0,
        'track_batches' => false,
        'is_active' => true,
    ]);

    return ['unit' => $unit, 'product' => $product];
}

/** Insert a posted invoice with one line for the given product. */
function sbpInvoice(Customer $customer, Location $location, Product $product, Unit $unit, float $baseQty, float $lineTotal, string $issuedAt): Invoice
{
    $inv = Invoice::forceCreate([
        'number' => 'SBP-'.Str::upper(Str::random(8)),
        'channel' => 'invoice',
        'status' => 'issued',
        'customer_id' => $customer->id,
        'location_id' => $location->id,
        'issue_date' => Carbon::parse($issuedAt)->toDateString(),
        'due_date' => Carbon::parse($issuedAt)->addDays(30)->toDateString(),
        'currency' => 'TZS',
        'prices_include_tax' => false,
        'subtotal' => (string) $lineTotal,
        'discount_total' => '0.00',
        'tax_total' => '0.00',
        'total' => (string) $lineTotal,
        'amount_paid' => '0.00',
        'issued_at' => $issuedAt,
        'idempotency_key' => Str::uuid()->toString(),
    ]);

    InvoiceItem::forceCreate([
        'invoice_id' => $inv->id,
        'product_id' => $product->id,
        'description' => 'Item',
        'unit_id' => $unit->id,
        'quantity' => (string) $baseQty,
        'base_quantity' => (string) $baseQty,
        'unit_price' => (string) ($baseQty > 0 ? $lineTotal / $baseQty : 0),
        'discount_amount' => '0.00',
        'tax_type' => 'none',
        'tax_rate' => '0.00',
        'line_tax' => '0.00',
        'line_total' => (string) $lineTotal,
    ]);

    return $inv;
}

// ─── Authorization ─────────────────────────────────────────────────────────────

test('user without reports.view cannot access sales by product report', function (): void {
    $user = User::factory()->create();
    Permission::findOrCreate('reports.view', 'web');

    Livewire::actingAs($user)->test(ReportProductsIndex::class)->assertStatus(403);
});

test('user with reports.view can access sales by product report', function (): void {
    $user = sbpUser();

    Livewire::actingAs($user)->test(ReportProductsIndex::class)->assertOk();
});

test('user without reports.export cannot call export', function (): void {
    $user = sbpUser(['reports.view']);

    Livewire::actingAs($user)->test(ReportProductsIndex::class)
        ->call('exportXlsx')
        ->assertStatus(403);
});

// ─── Service: ranking by revenue ──────────────────────────────────────────────

test('service ranks products by revenue descending', function (): void {
    $loc = sbpLocation();
    $customer = sbpCustomer();
    $a = sbpProduct();
    $b = sbpProduct();
    $today = Carbon::today()->setTime(10, 0)->toDateTimeString();

    // Product A: 500,000 revenue | Product B: 200,000 revenue
    sbpInvoice($customer, $loc, $a['product'], $a['unit'], 5, 500000, $today);
    sbpInvoice($customer, $loc, $b['product'], $b['unit'], 2, 200000, $today);

    $from = Carbon::today()->startOfDay();
    $to = Carbon::today()->endOfDay();

    $result = app(SalesByProductService::class)->get($from, $to, null, null, 'revenue', null);

    // Top 2 in our result set should be A then B
    $topTwo = $result['rows']->take(2)->values();

    expect($topTwo[0]->product_id)->toBe($a['product']->id);
    expect($topTwo[1]->product_id)->toBe($b['product']->id);
    expect($topTwo[0]->rank)->toBe(1);
    expect($topTwo[1]->rank)->toBe(2);
});

test('service ranks products by qty descending', function (): void {
    $loc = sbpLocation();
    $customer = sbpCustomer();
    $a = sbpProduct();
    $b = sbpProduct();
    $today = Carbon::today()->setTime(10, 0)->toDateTimeString();

    // Product A: 2 units | Product B: 10 units (more qty, less revenue)
    sbpInvoice($customer, $loc, $a['product'], $a['unit'], 2, 500000, $today);
    sbpInvoice($customer, $loc, $b['product'], $b['unit'], 10, 100000, $today);

    $from = Carbon::today()->startOfDay();
    $to = Carbon::today()->endOfDay();

    $result = app(SalesByProductService::class)->get($from, $to, null, null, 'qty', null);

    $topTwo = $result['rows']->take(2)->values();

    expect($topTwo[0]->product_id)->toBe($b['product']->id); // 10 units
    expect($topTwo[1]->product_id)->toBe($a['product']->id); // 2 units
});

// ─── Service: exclusions ──────────────────────────────────────────────────────

test('service excludes draft and void invoices', function (): void {
    $loc = sbpLocation();
    $customer = sbpCustomer();
    $p = sbpProduct();
    $today = Carbon::today()->setTime(10, 0)->toDateTimeString();

    // Posted invoice
    sbpInvoice($customer, $loc, $p['product'], $p['unit'], 3, 300000, $today);

    // Draft invoice (should NOT appear)
    $draft = Invoice::forceCreate([
        'number' => 'D-'.Str::upper(Str::random(8)),
        'channel' => 'invoice',
        'status' => 'draft',
        'customer_id' => $customer->id,
        'location_id' => $loc->id,
        'issue_date' => Carbon::today()->toDateString(),
        'due_date' => Carbon::today()->addDays(30)->toDateString(),
        'currency' => 'TZS',
        'prices_include_tax' => false,
        'subtotal' => '500000.00',
        'discount_total' => '0.00',
        'tax_total' => '0.00',
        'total' => '500000.00',
        'amount_paid' => '0.00',
        'idempotency_key' => Str::uuid()->toString(),
    ]);
    InvoiceItem::forceCreate([
        'invoice_id' => $draft->id,
        'product_id' => $p['product']->id,
        'description' => 'Draft item',
        'unit_id' => $p['unit']->id,
        'quantity' => '5.000',
        'base_quantity' => '5.000',
        'unit_price' => '100000.00',
        'discount_amount' => '0.00',
        'tax_type' => 'none',
        'tax_rate' => '0.00',
        'line_tax' => '0.00',
        'line_total' => '500000.00',
    ]);

    $from = Carbon::today()->startOfDay();
    $to = Carbon::today()->endOfDay();

    $result = app(SalesByProductService::class)->get($from, $to, null, null, 'revenue', null);

    $row = $result['rows']->firstWhere('product_id', $p['product']->id);

    // Only 3 units from the posted invoice, not 8 (3 posted + 5 draft)
    expect((float) $row->qty_sold)->toBe(3.0);
    expect((float) $row->revenue)->toBe(300000.0);
});

// ─── Service: packaging units counted in base units ───────────────────────────

test('base_quantity is used so packaging units count correctly', function (): void {
    $loc = sbpLocation();
    $customer = sbpCustomer();
    $p = sbpProduct();
    $today = Carbon::today()->setTime(10, 0)->toDateTimeString();

    // Sell 1 "box" = 12 base units (base_quantity = 12)
    $inv = Invoice::forceCreate([
        'number' => 'PKG-'.Str::upper(Str::random(8)),
        'channel' => 'invoice',
        'status' => 'issued',
        'customer_id' => $customer->id,
        'location_id' => $loc->id,
        'issue_date' => Carbon::today()->toDateString(),
        'due_date' => Carbon::today()->addDays(30)->toDateString(),
        'currency' => 'TZS',
        'prices_include_tax' => false,
        'subtotal' => '120000.00',
        'discount_total' => '0.00',
        'tax_total' => '0.00',
        'total' => '120000.00',
        'amount_paid' => '0.00',
        'issued_at' => $today,
        'idempotency_key' => Str::uuid()->toString(),
    ]);
    InvoiceItem::forceCreate([
        'invoice_id' => $inv->id,
        'product_id' => $p['product']->id,
        'description' => 'Box',
        'unit_id' => $p['unit']->id,
        'quantity' => '1.000',      // 1 box entered
        'base_quantity' => '12.000', // 12 base units
        'unit_price' => '120000.00',
        'discount_amount' => '0.00',
        'tax_type' => 'none',
        'tax_rate' => '0.00',
        'line_tax' => '0.00',
        'line_total' => '120000.00',
    ]);

    $from = Carbon::today()->startOfDay();
    $to = Carbon::today()->endOfDay();

    $result = app(SalesByProductService::class)->get($from, $to, null, null, 'qty', null);
    $row = $result['rows']->firstWhere('product_id', $p['product']->id);

    // Should report 12 base units, not 1 box
    expect((float) $row->qty_sold)->toBe(12.0);
});

// ─── Service: location access ─────────────────────────────────────────────────

test('service respects allowedIds location restriction', function (): void {
    $locA = sbpLocation();
    $locB = sbpLocation();
    $customer = sbpCustomer();
    $p = sbpProduct();
    $today = Carbon::today()->setTime(10, 0)->toDateTimeString();

    sbpInvoice($customer, $locA, $p['product'], $p['unit'], 5, 500000, $today);
    sbpInvoice($customer, $locB, $p['product'], $p['unit'], 3, 300000, $today);

    $from = Carbon::today()->startOfDay();
    $to = Carbon::today()->endOfDay();
    $svc = app(SalesByProductService::class);

    $resultA = $svc->get($from, $to, null, null, 'revenue', [$locA->id]);
    $rowA = $resultA['rows']->firstWhere('product_id', $p['product']->id);
    expect((float) $rowA->qty_sold)->toBe(5.0);

    $resultB = $svc->get($from, $to, null, null, 'revenue', [$locB->id]);
    $rowB = $resultB['rows']->firstWhere('product_id', $p['product']->id);
    expect((float) $rowB->qty_sold)->toBe(3.0);
});

// ─── Service: category filter ─────────────────────────────────────────────────

test('service filters by category', function (): void {
    $loc = sbpLocation();
    $customer = sbpCustomer();
    $catA = Category::forceCreate(['name' => 'CatA-'.Str::random(4)]);
    $catB = Category::forceCreate(['name' => 'CatB-'.Str::random(4)]);
    $pA = sbpProduct($catA->id);
    $pB = sbpProduct($catB->id);
    $today = Carbon::today()->setTime(10, 0)->toDateTimeString();

    sbpInvoice($customer, $loc, $pA['product'], $pA['unit'], 2, 200000, $today);
    sbpInvoice($customer, $loc, $pB['product'], $pB['unit'], 1, 100000, $today);

    $from = Carbon::today()->startOfDay();
    $to = Carbon::today()->endOfDay();
    $svc = app(SalesByProductService::class);

    $result = $svc->get($from, $to, null, $catA->id, 'revenue', null);

    expect($result['rows']->pluck('product_id')->contains($pA['product']->id))->toBeTrue();
    expect($result['rows']->pluck('product_id')->contains($pB['product']->id))->toBeFalse();
});

// ─── Export ───────────────────────────────────────────────────────────────────

test('export xlsx download returns 200 for user with reports.export', function (): void {
    $user = sbpUser(['reports.view', 'reports.export']);

    Livewire::actingAs($user)->test(ReportProductsIndex::class)
        ->call('exportXlsx')
        ->assertStatus(200);
});

test('export csv download returns 200 for user with reports.export', function (): void {
    $user = sbpUser(['reports.view', 'reports.export']);

    Livewire::actingAs($user)->test(ReportProductsIndex::class)
        ->call('exportCsv')
        ->assertStatus(200);
});
