<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\OfferAvailability;
use App\Support\ServiceAvailability;
use Illuminate\Http\Request;

class ServiceAvailabilityController extends Controller
{
    public function update(Request $request)
    {
        $categories = ServiceAvailability::categories();

        $validated = $request->validate([
            'open' => ['nullable', 'array'],
            'message' => ['nullable', 'string', 'max:500'],
            'offers_listed' => ['nullable', 'array'],
            'offers_listed.*' => ['array'],
            'offers_listed.*.*' => ['string'],
            'offer_open' => ['nullable', 'array'],
            'offer_open.*' => ['array'],
        ]);

        // Checkboxes only appear in the payload when checked, so an absent key
        // means the admin closed that category.
        $openInput = $validated['open'] ?? [];

        foreach ($categories as $category) {
            ServiceAvailability::setOpen($category, array_key_exists($category, $openInput));
        }

        $this->updateOffers($validated['offers_listed'] ?? [], $validated['offer_open'] ?? []);

        ServiceAvailability::setMessage($validated['message'] ?? null);

        Setting::clearCache();

        return redirect()->route('admin.settings.service-availability')
            ->with('success', 'Service availability updated successfully.');
    }

    /**
     * Only offers the submitted form actually listed are changed, so one that appeared after the page was loaded (or a
     * request that lists none) is never closed by omission. Keys and labels come from the server's own catalogue.
     *
     * @param  array<string,array<int,string>>  $listed  category => offer keys shown on the form
     * @param  array<string,array<string,mixed>>  $open  category => offer key => checked
     */
    private function updateOffers(array $listed, array $open): void
    {
        if ($listed === []) {
            return;
        }

        $availability = new OfferAvailability;

        foreach ($availability->catalogue() as $category => $offers) {
            if (! isset($listed[$category])) {
                continue;
            }

            $closed = $availability->closedIn($category);

            foreach ($offers as $key => $offer) {
                if (! in_array((string) $key, $listed[$category], true)) {
                    continue;
                }

                if (isset($open[$category][$key])) {
                    unset($closed[$key]);
                } else {
                    $closed[$key] = $offer['label'];
                }
            }

            OfferAvailability::setClosed($category, $closed);
        }
    }
}
