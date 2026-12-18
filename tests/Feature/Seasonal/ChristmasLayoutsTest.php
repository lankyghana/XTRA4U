<?php

namespace Tests\Feature\Seasonal;

use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * The layer is included by the three root documents only, exactly once each, and only in season.
 */
class ChristmasLayoutsTest extends TestCase
{
    use RefreshDatabase;

    private const ROOT = '<div class="xmas" data-xmas-root';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function inSeason(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-24 12:00:00', 'Africa/Accra'));
    }

    private function outOfSeason(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-02-10 12:00:00', 'Africa/Accra'));
    }

    private function assertDecorated(string $html): void
    {
        $this->assertSame(1, substr_count($html, self::ROOT), 'exactly one Christmas layer');
        $this->assertStringContainsString('xmas-snow', $html);
        $this->assertStringContainsString('xmas-lights', $html);
        $this->assertStringContainsString('christmas', $html, 'christmas assets are referenced');
        $this->assertStringContainsString('aria-hidden="true"', $html);
    }

    private function assertPlain(string $html): void
    {
        $this->assertStringNotContainsString('data-xmas-root', $html);
        $this->assertStringNotContainsString('xmas-', $html);
        $this->assertStringNotContainsString('christmas', $html, 'no christmas CSS/JS is requested out of season');
    }

    public function test_customer_homepage_and_auth_pages(): void
    {
        $this->inSeason();
        foreach (['/', route('vendor.login.form'), route('admin.login')] as $url) {
            $this->assertDecorated($this->get($url)->assertOk()->getContent());
        }
    }

    public function test_checkout_and_other_public_pages_share_the_public_layout(): void
    {
        $this->inSeason();
        $this->assertDecorated($this->get(route('checkout.show'))->getContent());
    }

    public function test_vendor_dashboard(): void
    {
        $this->inSeason();
        $vendor = Vendor::factory()->create(['is_approved' => true])->fresh();

        $html = $this->actingAs($vendor, 'vendor')->get('/vendor/dashboard')->assertOk()->getContent();

        $this->assertDecorated($html);
    }

    public function test_only_the_public_layout_lifts_the_lights_above_its_fixed_header(): void
    {
        $this->inSeason();
        $vendor = Vendor::factory()->create(['is_approved' => true])->fresh();

        $this->assertStringContainsString('data-xmas-lift', $this->get('/')->getContent());
        $this->assertStringNotContainsString('data-xmas-lift', $this->actingAs($vendor, 'vendor')->get('/vendor/dashboard')->getContent());
    }

    public function test_admin_dashboard(): void
    {
        $this->inSeason();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->assertDecorated($this->get(route('admin.dashboard'))->assertOk()->getContent());
    }

    public function test_every_surface_is_plain_out_of_season(): void
    {
        $this->outOfSeason();
        $vendor = Vendor::factory()->create(['is_approved' => true])->fresh();

        $this->assertPlain($this->get('/')->assertOk()->getContent());
        $this->assertPlain($this->get(route('admin.login'))->getContent());
        $this->assertPlain($this->actingAs($vendor, 'vendor')->get('/vendor/dashboard')->getContent());

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->assertPlain($this->get(route('admin.dashboard'))->getContent());
    }

    public function test_kill_switch_removes_the_layer_in_season(): void
    {
        $this->inSeason();
        config(['christmas.enabled' => false]);

        $this->assertPlain($this->get('/')->assertOk()->getContent());
    }

    public function test_the_component_renders_only_once_even_if_included_twice(): void
    {
        $this->inSeason();

        $html = Blade::render('<x-seasonal.christmas /><x-seasonal.christmas />');

        $this->assertSame(1, substr_count($html, self::ROOT));
    }

    public function test_the_layer_never_takes_pointer_events_and_has_no_layout_footprint(): void
    {
        $this->inSeason();
        $html = Blade::render('<x-seasonal.christmas />');

        // every fixed decorative layer carries pointer-events:none inline (before any CSS is applied)
        foreach (['xmas-snow', 'xmas-lights', 'xmas-sleigh', 'xmas-greet'] as $layer) {
            $this->assertMatchesRegularExpression('/class="'.$layer.'"[^>]*position:fixed[^>]*pointer-events:none/', $html, $layer);
        }
        $this->assertMatchesRegularExpression('/'.preg_quote(self::ROOT, '/').'\s+style="display:contents"/', $html);
    }

    public function test_emails_receipts_and_json_never_include_the_layer(): void
    {
        $this->inSeason();

        // the print receipt and mail templates are standalone documents; none of them includes the component
        foreach (['checkout/receipt', 'emails/vendor-approved', 'emails/vendor-password-reset'] as $view) {
            $this->assertStringNotContainsString(
                'x-seasonal.christmas',
                file_get_contents(resource_path("views/$view.blade.php")),
                $view
            );
        }

        $this->getJson('/api/does-not-exist')->assertNotFound();
        $this->assertStringNotContainsString(self::ROOT, $this->getJson('/api/does-not-exist')->getContent());
    }
}
