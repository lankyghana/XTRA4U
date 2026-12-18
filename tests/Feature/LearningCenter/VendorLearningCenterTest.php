<?php

namespace Tests\Feature\LearningCenter;

use App\Models\VendorTutorial;

class VendorLearningCenterTest extends LearningCenterTestCase
{
    public function test_guest_is_sent_to_vendor_login(): void
    {
        $t = VendorTutorial::factory()->create();

        $this->get(route('vendor.tutorials.index'))->assertRedirect(route('vendor.login.form'));
        $this->get(route('vendor.tutorials.show', $t->id))->assertRedirect(route('vendor.login.form'));
    }

    public function test_unapproved_vendor_cannot_access(): void
    {
        $this->actingAsVendor(approved: false);
        $t = VendorTutorial::factory()->create(['title' => 'Members only']);

        $this->get(route('vendor.tutorials.index'))->assertRedirect(route('vendor.login.form'));
        $this->get(route('vendor.tutorials.show', $t->id))->assertRedirect(route('vendor.login.form'));
    }

    public function test_admin_session_is_not_a_vendor(): void
    {
        $this->actingAsAdminGuard();

        $this->get(route('vendor.tutorials.index'))->assertRedirect(route('vendor.login.form'));
    }

    public function test_approved_vendor_sees_published_tutorials_only(): void
    {
        $this->actingAsVendor();
        VendorTutorial::factory()->create(['title' => 'Visible guide']);
        VendorTutorial::factory()->draft()->create(['title' => 'Secret draft']);
        $deleted = VendorTutorial::factory()->create(['title' => 'Removed guide']);
        $deleted->delete();

        $this->get(route('vendor.tutorials.index'))
            ->assertOk()
            ->assertSee('Tutorials')
            ->assertSee('Visible guide')
            ->assertDontSee('Secret draft')
            ->assertDontSee('Removed guide');
    }

    public function test_empty_state(): void
    {
        $this->actingAsVendor();
        VendorTutorial::factory()->draft()->create();

        $this->get(route('vendor.tutorials.index'))->assertOk()->assertSee('No tutorials yet');
    }

    public function test_vendor_can_watch_a_published_tutorial(): void
    {
        $this->actingAsVendor();
        $t = VendorTutorial::factory()->videoId(self::GOOD_ID)->create(['title' => 'Watch me', 'description' => "Line one\nLine two"]);

        $response = $this->get(route('vendor.tutorials.show', $t->id));

        $response->assertOk()
            ->assertSee('Watch me')
            ->assertSee('Line one')
            ->assertSee('Back to tutorials')
            ->assertSee('src="https://www.youtube-nocookie.com/embed/'.self::GOOD_ID.'?rel=0"', false)
            ->assertSee('allowfullscreen', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('https://www.youtube.com/watch?v='.self::GOOD_ID, false);
        $this->assertStringNotContainsString('autoplay=1', $response->getContent());
    }

    public function test_draft_deleted_and_unknown_tutorials_are_not_found_by_direct_url(): void
    {
        $this->actingAsVendor();
        $draft = VendorTutorial::factory()->draft()->create();
        $unpublished = VendorTutorial::factory()->create();
        $unpublished->update(['status' => 'draft']);
        $deleted = VendorTutorial::factory()->create();
        $deleted->delete();

        foreach ([$draft->id, $unpublished->id, $deleted->id, 999999] as $id) {
            $this->get(route('vendor.tutorials.show', $id))->assertNotFound();
        }
        $this->get('/vendor/tutorials/not-a-number')->assertNotFound();
    }

    public function test_search_by_title(): void
    {
        $this->actingAsVendor();
        VendorTutorial::factory()->create(['title' => 'Withdraw your earnings']);
        VendorTutorial::factory()->create(['title' => 'Create a product']);

        $this->get(route('vendor.tutorials.index', ['q' => 'withdraw']))
            ->assertSee('Withdraw your earnings')->assertDontSee('Create a product');
        $this->get(route('vendor.tutorials.index', ['q' => 'nothing-like-this']))
            ->assertSee('No tutorials match your search');
    }

    public function test_category_filter(): void
    {
        $this->actingAsVendor();
        VendorTutorial::factory()->create(['title' => 'API intro', 'category' => 'Developer API']);
        VendorTutorial::factory()->create(['title' => 'First order', 'category' => 'Getting Started']);

        $this->get(route('vendor.tutorials.index', ['category' => 'Developer API']))
            ->assertSee('API intro')->assertDontSee('First order');
        // An unknown category is ignored rather than leaking anything or erroring.
        $this->get(route('vendor.tutorials.index', ['category' => 'Nope']))->assertOk()->assertSee('API intro')->assertSee('First order');
    }

    public function test_category_dropdown_lists_only_categories_with_published_tutorials(): void
    {
        $this->actingAsVendor();
        VendorTutorial::factory()->create(['category' => 'USSD Subscription']);
        VendorTutorial::factory()->draft()->create(['category' => 'Developer API']);

        $this->assertSame(['USSD Subscription'], $this->get(route('vendor.tutorials.index'))->viewData('categories')->all());
    }

    public function test_featured_tutorials_are_shown_first_and_not_repeated(): void
    {
        $this->actingAsVendor();
        VendorTutorial::factory()->featured()->create(['title' => 'Featured guide']);
        VendorTutorial::factory()->create(['title' => 'Ordinary guide']);

        $response = $this->get(route('vendor.tutorials.index'));
        $response->assertSee('Featured tutorials')->assertSee('Latest tutorials')->assertSee('Featured guide')->assertSee('Ordinary guide');
        $this->assertSame(1, substr_count($response->getContent(), '>Featured guide</h3>'));

        $this->assertSame(['Featured guide'], $response->viewData('featured')->pluck('title')->all());
        $this->assertSame(['Ordinary guide'], $response->viewData('tutorials')->pluck('title')->all());
    }

    public function test_featured_draft_is_never_shown(): void
    {
        $this->actingAsVendor();
        VendorTutorial::factory()->draft()->featured()->create(['title' => 'Hidden featured']);

        $this->get(route('vendor.tutorials.index'))->assertDontSee('Hidden featured')->assertDontSee('Featured tutorials');
    }

    public function test_ordering_is_featured_then_display_order_then_newest(): void
    {
        $this->actingAsVendor();
        VendorTutorial::factory()->create(['title' => 'C old order 0', 'display_order' => 0, 'published_at' => now()->subDays(5)]);
        VendorTutorial::factory()->create(['title' => 'D new order 0', 'display_order' => 0, 'published_at' => now()->subDay()]);
        VendorTutorial::factory()->create(['title' => 'B order 1', 'display_order' => 1]);
        VendorTutorial::factory()->featured()->create(['title' => 'A featured order 9', 'display_order' => 9]);

        // Filtered view (search matches everything): single list, featured first.
        $titles = $this->get(route('vendor.tutorials.index', ['q' => 'o']))->viewData('tutorials')->pluck('title')->all();
        $this->assertSame(['A featured order 9', 'D new order 0', 'C old order 0', 'B order 1'], $titles);
    }

    public function test_pagination(): void
    {
        $this->actingAsVendor();
        VendorTutorial::factory()->count(14)->create();

        $first = $this->get(route('vendor.tutorials.index'));
        $this->assertSame(12, $first->viewData('tutorials')->count());
        $this->assertSame(14, $first->viewData('tutorials')->total());

        $second = $this->get(route('vendor.tutorials.index', ['page' => 2]));
        $this->assertSame(2, $second->viewData('tutorials')->count());
        $second->assertOk();
    }

    public function test_pagination_keeps_filters(): void
    {
        $this->actingAsVendor();
        VendorTutorial::factory()->count(13)->create(['title' => 'Guide']);

        $this->get(route('vendor.tutorials.index', ['q' => 'Guide']))->assertSee('q=Guide', false);
    }

    public function test_dashboard_shows_up_to_three_published_tutorials(): void
    {
        $this->actingAsVendor();
        VendorTutorial::factory()->featured()->create(['title' => 'Dash featured']);
        VendorTutorial::factory()->count(4)->sequence(
            ['title' => 'Dash one'], ['title' => 'Dash two'], ['title' => 'Dash three'], ['title' => 'Dash four'],
        )->create();
        VendorTutorial::factory()->draft()->create(['title' => 'Dash draft']);

        $response = $this->get(route('vendor.dashboard'));
        $response->assertOk()->assertSee('Learn How to Use XTRA4U')->assertSee('View All Tutorials')->assertSee('Dash featured')->assertDontSee('Dash draft');
        preg_match_all('#href="'.preg_quote(url('/vendor/tutorials/'), '#').'/(\d+)"#', $response->getContent(), $m);
        $this->assertCount(3, array_unique($m[1]));
    }

    public function test_dashboard_hides_the_section_when_there_is_nothing_to_show(): void
    {
        $this->actingAsVendor();

        $this->get(route('vendor.dashboard'))->assertOk()->assertDontSee('Learn How to Use XTRA4U');
    }

    public function test_navigation_has_a_learning_center_link(): void
    {
        $this->actingAsVendor();

        $this->get(route('vendor.dashboard'))->assertSee(route('vendor.tutorials.index'), false)->assertSee('Tutorials');
    }

    public function test_player_page_allows_only_the_privacy_enhanced_youtube_frame(): void
    {
        $this->actingAsVendor();
        $t = VendorTutorial::factory()->create();

        $csp = $this->get(route('vendor.tutorials.show', $t->id))->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/frame-src [^;]*https:\/\/www\.youtube-nocookie\.com/", $csp);
        $this->assertStringNotContainsString('https://www.youtube.com', $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);

        // Every other page keeps the old frame-src.
        $other = $this->get(route('vendor.tutorials.index'))->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('youtube', $other);
    }

    public function test_admin_preview_page_allows_the_youtube_frame(): void
    {
        $this->actingAsAdminGuard();
        $t = VendorTutorial::factory()->create();

        $this->assertStringContainsString('https://www.youtube-nocookie.com', $this->get(route('admin.tutorials.preview', $t))->headers->get('Content-Security-Policy'));
        $this->assertStringNotContainsString('youtube', (string) $this->get(route('admin.tutorials.index'))->headers->get('Content-Security-Policy'));
    }
}
