<?php

use App\Livewire\Actions\Authorization\EnsureSystemRoles;
use App\Livewire\Shared\LocationSwitcher;
use App\Models\User;
use Livewire\Livewire;

// ─── Helpers ──────────────────────────────────────────────────────────────────

function lsnAdmin(): User
{
    app(EnsureSystemRoles::class)();
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole('Admin');

    return $user;
}

/**
 * Find the LocationSwitcher wire:snapshot from a page's HTML.
 * Returns the decoded JSON string, or null when the component is not present.
 */
function lsnSnapshot(string $html): ?string
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

    foreach ($matches[1] as $encoded) {
        $json = htmlspecialchars_decode($encoded, ENT_QUOTES | ENT_SUBSTITUTE);
        $data = json_decode($json, true);

        if (($data['memo']['name'] ?? null) === 'shared.location-switcher') {
            return $json;
        }
    }

    return null;
}

// ─── Component-level (Livewire::test) ─────────────────────────────────────────

test('mount captures the page URL', function (): void {
    $this->actingAs(lsnAdmin());

    $component = Livewire::test(LocationSwitcher::class);

    expect($component->pageUrl)->not->toBeEmpty();
});

test('switchTo redirects to the URL captured during mount', function (): void {
    $this->actingAs(lsnAdmin());
    $loc2 = makeTestLocation();

    $component = Livewire::test(LocationSwitcher::class);
    $capturedUrl = $component->pageUrl;

    $component->call('switchTo', $loc2->id)
        ->assertRedirect($capturedUrl);
});

// ─── Real HTTP: switching location stays on the same page ─────────────────────

test('switching location from dashboard redirects back to dashboard', function (): void {
    $this->actingAs(lsnAdmin());
    makeTestLocation(); // first location
    $loc2 = makeTestLocation(); // second so the switcher is interactive

    $html = $this->get(route('dashboard'))->assertOk()->getContent();
    $snapshot = lsnSnapshot($html);
    expect($snapshot)->not->toBeNull('LocationSwitcher snapshot not found in dashboard HTML');

    $response = $this->withHeaders(['X-Livewire' => '1', 'Content-Type' => 'application/json'])
        ->postJson(route('default-livewire.update'), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [['method' => 'switchTo', 'params' => [$loc2->id]]],
            ]],
        ]);

    $response->assertOk();
    expect($response->json('components.0.effects.redirect'))->toBe(route('dashboard'));
});

test('switching location from inventory redirects back to inventory', function (): void {
    $this->actingAs(lsnAdmin());
    makeTestLocation();
    $loc2 = makeTestLocation();

    $html = $this->get(route('inventory.index'))->assertOk()->getContent();
    $snapshot = lsnSnapshot($html);
    expect($snapshot)->not->toBeNull('LocationSwitcher snapshot not found in inventory HTML');

    $response = $this->withHeaders(['X-Livewire' => '1', 'Content-Type' => 'application/json'])
        ->postJson(route('default-livewire.update'), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [['method' => 'switchTo', 'params' => [$loc2->id]]],
            ]],
        ]);

    $response->assertOk();
    expect($response->json('components.0.effects.redirect'))->toBe(route('inventory.index'));
});

test('switching location from customers redirects back to customers', function (): void {
    $this->actingAs(lsnAdmin());
    makeTestLocation();
    $loc2 = makeTestLocation();

    $html = $this->get(route('customers.index'))->assertOk()->getContent();
    $snapshot = lsnSnapshot($html);
    expect($snapshot)->not->toBeNull('LocationSwitcher snapshot not found in customers HTML');

    $response = $this->withHeaders(['X-Livewire' => '1', 'Content-Type' => 'application/json'])
        ->postJson(route('default-livewire.update'), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [['method' => 'switchTo', 'params' => [$loc2->id]]],
            ]],
        ]);

    $response->assertOk();
    expect($response->json('components.0.effects.redirect'))->toBe(route('customers.index'));
});

// ─── Fortify: session-expired Livewire intended URL is discarded ───────────────

test('logging in after session expired during a Livewire action lands on a normal page', function (): void {
    $admin = lsnAdmin();
    $livewireUrl = route('default-livewire.update');

    $response = $this->withSession(['url.intended' => $livewireUrl])
        ->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

    $location = $response->headers->get('Location');
    expect($location)->not->toContain('livewire');
    expect($location)->toBe(route('dashboard'));
});
