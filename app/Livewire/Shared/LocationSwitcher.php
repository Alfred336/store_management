<?php

namespace App\Livewire\Shared;

use App\Services\Access\LocationAccess;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Top-bar location switcher.
 *
 * Visible only when the user has two or more allowed locations.
 * Switching stores the choice in the session via LocationAccess::setCurrentLocationId()
 * and triggers a full-page redirect so all scoped queries immediately reflect the new location.
 */
class LocationSwitcher extends Component
{
    #[Locked]
    public int $currentId = 0;

    /**
     * The full URL of the page on which this component was first rendered.
     * Captured once in mount() (which runs on the real page GET request) so
     * that switchTo() can redirect back here even though it executes during a
     * Livewire update POST, where request()->url() would return the update
     * endpoint itself.
     */
    #[Locked]
    public string $pageUrl = '';

    public function mount(LocationAccess $locationAccess): void
    {
        $user = auth()->user();
        if ($user === null) {
            return;
        }
        $this->currentId = $locationAccess->currentLocationId($user) ?? 0;
        $this->pageUrl = request()->fullUrl();
    }

    public function switchTo(int $locationId, LocationAccess $locationAccess): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $locationAccess->setCurrentLocationId($user, $locationId);
        $this->currentId = $locationId;

        // Redirect to the page URL captured during mount (the real page, not the
        // Livewire update endpoint that would be in request()->url() right now).
        $this->redirect($this->pageUrl, navigate: true);
    }

    public function render(LocationAccess $locationAccess): View
    {
        $user = auth()->user();

        $locations = $user !== null ? $locationAccess->allowedLocations($user) : collect();

        return view('livewire.shared.location-switcher', [
            'locations' => $locations,
        ]);
    }
}
