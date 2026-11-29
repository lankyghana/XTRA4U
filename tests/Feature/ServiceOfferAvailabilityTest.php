<?php

namespace Tests\Feature;

use App\Models\NetworkService;
use App\Models\Order;
use App\Models\Product;
use App\Models\ResellerProduct;
use App\Models\ResultCheckerOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorResultCheckerSetting;
use App\Models\WalletTopup;
use App\Services\Catalogue\PublicCatalogueReadService;
use App\Support\OfferAvailability;
use App\Support\PlatformServiceCatalog;
use App\Support\PlatformServiceVendor;
use App\Support\ServiceAvailability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Closing one network / service (e.g. MTN) while the rest of its category stays open. */
class ServiceOfferAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private function actingAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function product(Vendor $vendor, array $meta, string $name = 'Bundle'): Product
    {
        return Product::create([
            'vendor_id' => $vendor->id,
            'name' => $name,
            'description' => json_encode($meta + ['category' => 'data']),
            'price' => 5.00,
            'is_active' => true,
        ]);
    }

    private function close(string $category, string $name): void
    {
        OfferAvailability::setClosed($category, [OfferAvailability::key($name) => $name]);
    }

    private function checkout(Vendor $vendor, array $extra)
    {
        return $this->postJson(route('checkout.process'), $extra + [
            'vendor_id' => $vendor->id,
            'service_id' => 'svc-1',
            'package_id' => 'pkg-1',
            'amount' => 5.00,
            'recipient_phone' => '0244000000',
        ]);
    }

    public function test_offers_are_open_by_default_and_spellings_share_a_key(): void
    {
        $this->assertFalse((new OfferAvailability)->isClosed('data', 'MTN'));

        $this->close('data', 'MTN');

        $availability = new OfferAvailability;
        $this->assertTrue($availability->isClosed('data', 'mtn'));
        $this->assertTrue($availability->isClosed('data', 'Yello'));
        $this->assertFalse($availability->isClosed('data', 'Telecel'));
        $this->assertFalse($availability->isClosed('shop', 'MTN'));

        $this->assertSame(OfferAvailability::key('AirtelTigo'), OfferAvailability::key('AT'));
        $this->assertNotSame(OfferAvailability::key('AT iShare'), OfferAvailability::key('AT BigTime'));
    }

    public function test_product_without_network_falls_back_to_its_fulfilment_network(): void
    {
        $this->close('data', 'MTN');
        $vendor = Vendor::factory()->create();

        $unlabelled = $this->product($vendor, ['external_mappings' => ['gigshub' => ['network' => 'mtn']]]);
        $labelled = $this->product($vendor, ['network' => 'Telecel', 'external_network' => 'mtn']);

        $this->assertTrue((new OfferAvailability)->isProductClosed($unlabelled));
        $this->assertFalse((new OfferAvailability)->isProductClosed($labelled));
    }

    public function test_admin_page_lists_registered_and_in_use_offers(): void
    {
        $this->actingAdmin();
        NetworkService::factory()->create(['name' => 'Telecel', 'category' => 'data', 'service_type' => 'general']);
        $this->product(Vendor::factory()->create(), ['network' => 'MTN']);

        $this->get(route('admin.settings.service-availability'))
            ->assertOk()
            ->assertSee('offer_open[data][mtn]', false)
            ->assertSee('offer_open[data][telecel]', false);
    }

    public function test_admin_can_close_and_reopen_one_offer(): void
    {
        $this->actingAdmin();
        $this->product(Vendor::factory()->create(), ['network' => 'MTN']);
        $this->product(Vendor::factory()->create(), ['network' => 'Telecel']);

        $this->put(route('admin.settings.service-availability.update'), [
            'open' => ['data' => '1'],
            'offers_listed' => ['data' => ['mtn', 'telecel', 'made-up']],
            'offer_open' => ['data' => ['telecel' => '1']],
        ])->assertSessionHas('success');

        $this->assertSame(['mtn' => 'MTN'], (new OfferAvailability)->closedIn('data'));
        $this->assertTrue(ServiceAvailability::isOpen('data'));

        $this->put(route('admin.settings.service-availability.update'), [
            'open' => ['data' => '1'],
            'offers_listed' => ['data' => ['mtn', 'telecel']],
            'offer_open' => ['data' => ['mtn' => '1', 'telecel' => '1']],
        ])->assertSessionHas('success');

        $this->assertSame([], (new OfferAvailability)->closedIn('data'));
    }

    public function test_an_offer_the_form_did_not_list_keeps_its_state(): void
    {
        $this->actingAdmin();
        $this->close('data', 'MTN');
        $this->product(Vendor::factory()->create(), ['network' => 'Telecel']);

        $this->put(route('admin.settings.service-availability.update'), ['open' => ['data' => '1']]);
        $this->assertTrue((new OfferAvailability)->isClosed('data', 'MTN'));

        $this->put(route('admin.settings.service-availability.update'), [
            'open' => ['data' => '1'],
            'offers_listed' => ['data' => ['telecel']],
            'offer_open' => ['data' => ['telecel' => '1']],
        ]);

        // Still closed, still listed (so it can be reopened) although no product uses it any more.
        $this->assertSame(['mtn' => 'MTN'], (new OfferAvailability)->closedIn('data'));
        $this->assertFalse((new OfferAvailability)->catalogue()['data']['mtn']['open']);
    }

    public function test_checkout_blocks_only_the_closed_network_including_reseller_listings(): void
    {
        $this->close('data', 'MTN');
        ServiceAvailability::setMessage('MTN is paused.');

        $owner = Vendor::factory()->create();
        $mtn = $this->product($owner, ['network' => 'MTN']);
        $telecel = $this->product($owner, ['network' => 'Telecel']);

        $this->checkout($owner, ['original_product_id' => $mtn->id])
            ->assertStatus(422)->assertJson(['message' => 'MTN is paused.']);

        $reseller = Vendor::factory()->create();
        $mtn->update(['is_resellable' => true]);
        $listing = ResellerProduct::create([
            'reseller_vendor_id' => $reseller->id,
            'owner_vendor_id' => $owner->id,
            'product_id' => $mtn->id,
            'base_price' => 5,
            'markup_price' => 1,
            'is_active' => true,
        ]);

        $this->checkout($reseller, ['is_reseller_product' => true, 'reseller_product_id' => $listing->id])
            ->assertStatus(422)->assertJson(['message' => 'MTN is paused.']);

        $this->assertSame(0, Order::count());

        $response = $this->checkout($owner, ['original_product_id' => $telecel->id]);
        $this->assertNotSame('MTN is paused.', $response->json('message'));
        $this->assertSame(1, Order::count());
    }

    public function test_public_purchase_route_blocks_the_closed_network(): void
    {
        $this->close('data', 'MTN');
        $vendor = Vendor::factory()->create();
        $mtn = $this->product($vendor, ['network' => 'MTN']);

        $this->postJson(route('purchase'), [
            'vendor_id' => $vendor->id,
            'vendor_service_id' => $mtn->id,
            'recipient_phone_number' => '0244000000',
            'mobile_money_number' => '0244000000',
        ])->assertStatus(422)->assertJsonValidationErrors('vendor_service_id');

        $this->assertSame(0, Order::count());
    }

    private function quickBuyVendor(): Vendor
    {
        $vendor = Vendor::factory()->create(['is_approved' => true]);
        WalletTopup::create([
            'vendor_id' => $vendor->id,
            'reference' => 'qb-topup',
            'amount' => 50,
            'status' => 'completed',
            'consumed' => 0,
            'metadata' => ['purpose' => 'wallet_topup'],
        ]);
        $this->actingAs($vendor, 'vendor');

        return $vendor;
    }

    private function quickBuy(Product $product)
    {
        return $this->from(route('vendor.quick-buy.show'))->post(route('vendor.quick-buy.store'), [
            'product_id' => (string) $product->id,
            'recipient_phone_number' => '0244000000',
            'payment_method' => 'wallet',
        ]);
    }

    public function test_quick_buy_refuses_a_closed_network_without_touching_the_wallet(): void
    {
        $vendor = $this->quickBuyVendor();
        $mtn = $this->product($vendor, ['network' => 'MTN']);
        $telecel = $this->product($vendor, ['network' => 'Telecel']);
        $this->close('data', 'MTN');
        ServiceAvailability::setMessage('MTN is paused.');

        $this->quickBuy($mtn)
            ->assertRedirect(route('vendor.quick-buy.show'))
            ->assertSessionHasErrors(['vendor_service_id' => 'MTN is paused.']);

        $this->assertSame(0, Order::count());
        $this->assertEquals(0, WalletTopup::first()->consumed);

        $this->quickBuy($telecel)->assertSessionHasNoErrors();

        $this->assertSame([$telecel->id], Order::pluck('vendor_service_id')->all());
        $this->assertGreaterThan(0, (float) WalletTopup::first()->consumed);
    }

    public function test_quick_buy_refuses_a_closed_category(): void
    {
        $product = $this->product($this->quickBuyVendor(), ['network' => 'Telecel']);
        ServiceAvailability::setOpen('data', false);

        $this->quickBuy($product)->assertSessionHasErrors('vendor_service_id');

        $this->assertSame(0, Order::count());
        $this->assertEquals(0, WalletTopup::first()->consumed);
    }

    public function test_quick_buy_page_marks_closed_items_and_shows_refusals(): void
    {
        $vendor = $this->quickBuyVendor();
        $mtn = $this->product($vendor, ['network' => 'MTN'], 'MTN 1GB');
        $this->product($vendor, ['network' => 'Telecel'], 'Telecel 1GB');
        $this->close('data', 'MTN');
        ServiceAvailability::setMessage('MTN is paused.');

        $closed = $this->get(route('vendor.quick-buy.show'))
            ->assertOk()
            ->viewData('products')
            ->pluck('is_closed', 'name')
            ->all();

        $this->assertSame(['MTN 1GB' => true, 'Telecel 1GB' => false], $closed);

        $this->followingRedirects();
        $this->quickBuy($mtn)->assertOk()->assertSee('role="alert"', false)->assertSee('MTN is paused.');
    }

    public function test_storefront_and_platform_catalog_show_the_closed_network_without_packages(): void
    {
        $this->close('data', 'MTN');
        $vendor = Vendor::factory()->create(['is_approved' => true]);
        $this->product($vendor, ['network' => 'MTN'], 'MTN 1GB');
        $this->product($vendor, ['network' => 'Telecel'], 'Telecel 1GB');

        $storefront = $this->get(route('storefront.vendor', ['vendor' => $vendor->vendor_code]))
            ->assertOk()
            ->viewData('services');

        foreach ([$storefront, PlatformServiceCatalog::forVendor($vendor->fresh(), 'data')] as $services) {
            $byName = $services->keyBy('name');
            $this->assertTrue($byName['MTN']['is_closed']);
            $this->assertSame([], $byName['MTN']['packages']);
            $this->assertArrayNotHasKey('is_closed', $byName['Telecel']);
            $this->assertCount(1, $byName['Telecel']['packages']);
        }
    }

    public function test_public_catalogue_omits_the_closed_network(): void
    {
        $vendor = Vendor::factory()->create(['is_approved' => true]);
        PlatformServiceVendor::setVendorFor('data', $vendor->id);
        $mtn = $this->product($vendor, ['network' => 'MTN'], 'MTN 1GB');
        $this->product($vendor, ['network' => 'Telecel'], 'Telecel 1GB');
        $this->close('data', 'MTN');

        $catalogue = app(PublicCatalogueReadService::class);

        $this->assertSame(['Telecel 1GB'], array_column($catalogue->search(null, 'data', 'name', 1, 10)['items'], 'name'));
        $this->assertNull($catalogue->find('product_'.$mtn->id));
    }

    public function test_one_result_checker_can_be_closed(): void
    {
        $vendor = Vendor::factory()->create(['is_approved' => true]);
        $checker = NetworkService::factory()->create([
            'name' => 'BECE',
            'category' => 'results',
            'service_type' => 'results_checker',
            'base_price' => 50,
            'is_active' => true,
        ]);
        VendorResultCheckerSetting::create([
            'vendor_id' => $vendor->id,
            'service_id' => $checker->id,
            'profit_amount' => 10,
            'is_active' => true,
        ]);
        $this->close('results', 'BECE');

        $this->postJson(route('result-checkers.checkout', $vendor->vendor_code), [
            'service_id' => $checker->id,
            'quantity' => 1,
            'customer_phone' => '0244000000',
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->assertSame(0, ResultCheckerOrder::count());

        $card = PlatformServiceCatalog::resultCheckersForVendor($vendor)->first();
        $this->assertTrue($card['is_closed']);
        $this->assertSame([], $card['packages']);
    }
}
