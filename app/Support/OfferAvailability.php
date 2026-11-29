<?php

namespace App\Support;

use App\Models\NetworkService;
use App\Models\Product;
use App\Models\Setting;

/**
 * Admin-controlled on/off switches for ONE offer (a network or service, e.g. "MTN") inside a service category, so it
 * can be closed without closing the whole category (see ServiceAvailability for the category switch).
 *
 * An offer is OPEN unless an admin closed it. Each category stores its closed offers in one `settings` row as a
 * { key: label } JSON object.
 *
 * An offer is identified by a normalised key, so "MTN", "mtn" and "Yello" are the same offer, while distinct packages
 * of one operator (e.g. "AT iShare" / "AT BigTime") stay separate.
 *
 * Instances read straight from the `settings` table (never the cache, so they are safe inside the read-only AI tool
 * guard) and memoise per category: create one per request / operation and reuse it across a product loop.
 */
final class OfferAvailability
{
    /** Categories with nothing to sub-divide: AFA Registration is a single service. */
    private const CATEGORIES_WITHOUT_OFFERS = ['afa'];

    /** Different spellings of the same operator => one key. */
    private const ALIASES = [
        'yello' => 'mtn',
        'mtngh' => 'mtn',
        'vodafone' => 'telecel',
        'at' => 'airteltigo',
        'airtel' => 'airteltigo',
        'tigo' => 'airteltigo',
    ];

    /** @var array<string,array<string,string>> category => [offer key => label] of CLOSED offers */
    private array $closed = [];

    /** @var array<string,bool> category => is the whole category closed */
    private array $closedCategories = [];

    public static function key(string $name): string
    {
        $key = (string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($name));

        return self::ALIASES[$key] ?? $key;
    }

    /** @return array<string,string> offer key => label */
    public function closedIn(string $category): array
    {
        if (! isset($this->closed[$category])) {
            $stored = json_decode((string) Setting::getFresh(self::settingKey($category), ''), true);
            $this->closed[$category] = is_array($stored) ? $stored : [];
        }

        return $this->closed[$category];
    }

    public function isClosed(string $category, string $offerName): bool
    {
        $key = self::key($offerName);

        return $key !== '' && array_key_exists($key, $this->closedIn($category));
    }

    public function isProductClosed(?Product $product): bool
    {
        if (! $product) {
            return false;
        }

        $meta = json_decode((string) $product->description, true);

        return is_array($meta) && $this->isMetaClosed(ServiceAvailability::categoryForProduct($product), $meta);
    }

    /** True when a product cannot be sold: its whole category, or its network / service, is closed. */
    public function isProductUnavailable(?Product $product): bool
    {
        $category = ServiceAvailability::categoryForProduct($product);
        $this->closedCategories[$category] ??= ServiceAvailability::isClosedFresh($category);

        return $this->closedCategories[$category] || $this->isProductClosed($product);
    }

    /** @param array<string,mixed> $meta a product's decoded description */
    public function isMetaClosed(string $category, array $meta): bool
    {
        if ($this->closedIn($category) === []) {
            return false;
        }

        foreach (self::offerNames($meta) as $name) {
            if ($this->isClosed($category, $name)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string,string> $closed offer key => label */
    public static function setClosed(string $category, array $closed): void
    {
        Setting::set(self::settingKey($category), (string) json_encode((object) $closed), ServiceAvailability::GROUP);
    }

    /**
     * Everything an admin can switch, per category: the registered Networks / Services, any network found on an active
     * product, and anything already closed (so it can always be reopened). Categories with no offers are omitted.
     *
     * @return array<string,array<string,array{label:string,open:bool}>> category => offer key => offer
     */
    public function catalogue(): array
    {
        $categories = array_values(array_diff(ServiceAvailability::categories(), self::CATEGORIES_WITHOUT_OFFERS));
        $labels = array_fill_keys($categories, []);

        $add = function (string $category, string $name) use (&$labels): void {
            $key = self::key($name);
            if ($key !== '' && isset($labels[$category])) {
                $labels[$category][$key] ??= trim($name);
            }
        };

        // Registered names come first so their spelling is the one shown.
        foreach (NetworkService::orderBy('name')->get(['name', 'category', 'service_type']) as $service) {
            $add($service->service_type === 'results_checker' ? 'results' : (string) $service->category, (string) $service->name);
        }

        foreach (Product::query()->where('is_active', true)->select(['id', 'description'])->lazyById(500) as $product) {
            $meta = json_decode((string) $product->description, true);
            $name = is_array($meta) ? (self::offerNames($meta)[0] ?? null) : null;

            if ($name !== null) {
                $add(ServiceAvailability::categoryForProduct($product), $name);
            }
        }

        $catalogue = [];

        foreach ($categories as $category) {
            $closed = $this->closedIn($category);
            $offers = $labels[$category] + $closed;
            natcasesort($offers);

            foreach ($offers as $key => $label) {
                $catalogue[$category][$key] = ['label' => $label, 'open' => ! array_key_exists($key, $closed)];
            }
        }

        return $catalogue;
    }

    /**
     * The network / service names a product is sold under: what the storefront groups it by. Only when a product has
     * neither is its fulfilment network used, so an MTN bundle saved without a network cannot slip past a closure.
     *
     * @param  array<string,mixed>  $meta
     * @return list<string>
     */
    private static function offerNames(array $meta): array
    {
        $strings = fn (array $values) => array_values(array_filter($values, fn ($v) => is_string($v) && trim($v) !== ''));

        $names = $strings([$meta['network'] ?? null, $meta['service'] ?? null]);

        if ($names !== []) {
            return $names;
        }

        $mappings = is_array($meta['external_mappings'] ?? null) ? $meta['external_mappings'] : [];

        return $strings([
            $meta['external_network'] ?? null,
            ...array_values(array_map(fn ($m) => is_array($m) ? ($m['network'] ?? null) : null, $mappings)),
        ]);
    }

    private static function settingKey(string $category): string
    {
        return 'service_closed_offers.'.$category;
    }
}
