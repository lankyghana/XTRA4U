<?php

namespace Tests\Feature\LearningCenter;

use App\Models\User;
use App\Models\VendorTutorial;

class AdminTutorialManagementTest extends LearningCenterTestCase
{
    public function test_guest_is_sent_to_admin_login(): void
    {
        $tutorial = VendorTutorial::factory()->create();

        $this->get(route('admin.tutorials.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.tutorials.create'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.tutorials.store'), $this->validPayload())->assertRedirect(route('admin.login'));
        $this->get(route('admin.tutorials.edit', $tutorial))->assertRedirect(route('admin.login'));
        $this->put(route('admin.tutorials.update', $tutorial), $this->validPayload())->assertRedirect(route('admin.login'));
        $this->delete(route('admin.tutorials.destroy', $tutorial))->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('vendor_tutorials', 1);
    }

    public function test_vendor_cannot_reach_admin_tutorial_management(): void
    {
        $this->actingAsVendor();
        $tutorial = VendorTutorial::factory()->create(['title' => 'Original']);

        $this->get(route('admin.tutorials.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.tutorials.store'), $this->validPayload())->assertRedirect(route('admin.login'));
        $this->put(route('admin.tutorials.update', $tutorial), $this->validPayload(['title' => 'Hacked']))->assertRedirect(route('admin.login'));
        $this->post(route('admin.tutorials.unpublish', $tutorial))->assertRedirect(route('admin.login'));
        $this->delete(route('admin.tutorials.destroy', $tutorial))->assertRedirect(route('admin.login'));

        $this->assertSame('Original', $tutorial->fresh()->title);
        $this->assertTrue($tutorial->fresh()->isPublished());
        $this->assertNull($tutorial->fresh()->deleted_at);
    }

    public function test_non_admin_web_user_is_forbidden(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $this->actingAs($user, 'web');

        $this->get(route('admin.tutorials.index'))->assertForbidden();
        $this->post(route('admin.tutorials.store'), $this->validPayload())->assertForbidden();
    }

    public function test_admin_can_open_the_list_and_forms(): void
    {
        $this->actingAsAdminGuard();
        $tutorial = VendorTutorial::factory()->create(['title' => 'Placing orders']);

        $this->get(route('admin.tutorials.index'))->assertOk()->assertSee('Placing orders')->assertSee('Tutorials');
        $this->get(route('admin.tutorials.create'))->assertOk()->assertSee('YouTube link');
        $this->get(route('admin.tutorials.edit', $tutorial))->assertOk()->assertSee('Placing orders');
        $this->get(route('admin.tutorials.preview', $tutorial))->assertOk()
            ->assertSee('https://www.youtube-nocookie.com/embed/'.$tutorial->youtube_video_id, false);
    }

    public function test_role_admin_web_user_can_manage_too(): void
    {
        $user = $this->actingAsRoleAdminUser();

        $this->post(route('admin.tutorials.store'), $this->validPayload())->assertRedirect(route('admin.tutorials.index'));

        $this->assertSame('web:'.$user->id, VendorTutorial::first()->created_by);
    }

    public function test_empty_state_is_shown(): void
    {
        $this->actingAsAdminGuard();

        $this->get(route('admin.tutorials.index'))->assertOk()->assertSee('No tutorials yet');
    }

    public function test_admin_can_create_a_draft_tutorial(): void
    {
        $admin = $this->actingAsAdminGuard();

        $this->post(route('admin.tutorials.store'), $this->validPayload())
            ->assertRedirect(route('admin.tutorials.index'))
            ->assertSessionHas('success');

        $t = VendorTutorial::firstOrFail();
        $this->assertSame(self::GOOD_ID, $t->youtube_video_id);
        $this->assertSame(self::GOOD_URL, $t->youtube_url);
        $this->assertSame('draft', $t->status);
        $this->assertNull($t->published_at);
        $this->assertSame('04:35', $t->duration);
        $this->assertSame('admin:'.$admin->id, $t->created_by);
    }

    public function test_creating_as_published_sets_published_at(): void
    {
        $this->actingAsAdminGuard();

        $this->post(route('admin.tutorials.store'), $this->validPayload(['status' => 'published', 'is_featured' => '1']));

        $t = VendorTutorial::firstOrFail();
        $this->assertTrue($t->isPublished());
        $this->assertTrue($t->is_featured);
        $this->assertNotNull($t->published_at);
    }

    public function test_short_link_is_normalised_to_the_canonical_watch_url(): void
    {
        $this->actingAsAdminGuard();

        $this->post(route('admin.tutorials.store'), $this->validPayload(['youtube_url' => 'https://youtu.be/'.self::GOOD_ID.'?t=5']));

        $t = VendorTutorial::firstOrFail();
        $this->assertSame(self::GOOD_ID, $t->youtube_video_id);
        $this->assertSame(self::GOOD_URL, $t->youtube_url);
    }

    public function test_admin_can_edit_a_tutorial(): void
    {
        $this->actingAsAdminGuard();
        $t = VendorTutorial::factory()->create();

        $this->put(route('admin.tutorials.update', $t), $this->validPayload([
            'title' => 'Renamed', 'youtube_url' => 'https://youtu.be/abcdefghijk', 'category' => 'Developer API',
            'duration' => '', 'display_order' => '7', 'status' => 'published',
        ]))->assertRedirect(route('admin.tutorials.index'));

        $t->refresh();
        $this->assertSame('Renamed', $t->title);
        $this->assertSame('abcdefghijk', $t->youtube_video_id);
        $this->assertSame('Developer API', $t->category);
        $this->assertNull($t->duration);
        $this->assertSame(7, $t->display_order);
    }

    public function test_admin_can_publish_and_unpublish(): void
    {
        $this->actingAsAdminGuard();
        $t = VendorTutorial::factory()->draft()->create();

        $this->post(route('admin.tutorials.publish', $t))->assertRedirect()->assertSessionHas('success');
        $t->refresh();
        $this->assertSame('published', $t->status);
        $this->assertNotNull($t->published_at);

        $this->post(route('admin.tutorials.unpublish', $t))->assertRedirect()->assertSessionHas('success');
        $t->refresh();
        $this->assertSame('draft', $t->status);
        $this->assertNull($t->published_at);
    }

    public function test_editing_a_published_tutorial_keeps_its_publication_date(): void
    {
        $this->actingAsAdminGuard();
        $t = VendorTutorial::factory()->create(['published_at' => now()->subDays(10)]);
        $original = $t->published_at->timestamp;

        $this->put(route('admin.tutorials.update', $t), $this->validPayload(['status' => 'published', 'youtube_url' => $t->youtube_url]));

        $this->assertSame($original, $t->fresh()->published_at->timestamp);
    }

    public function test_admin_can_delete_a_tutorial(): void
    {
        $this->actingAsAdminGuard();
        $t = VendorTutorial::factory()->create();

        $this->delete(route('admin.tutorials.destroy', $t))->assertRedirect(route('admin.tutorials.index'))->assertSessionHas('success');

        $this->assertSoftDeleted('vendor_tutorials', ['id' => $t->id]);
        $this->get(route('admin.tutorials.edit', $t->id))->assertNotFound();
        $this->get(route('admin.tutorials.index'))->assertDontSee($t->title);
    }

    public function test_list_search_filters_and_pagination(): void
    {
        $this->actingAsAdminGuard();
        VendorTutorial::factory()->create(['title' => 'Wallet withdrawals explained', 'category' => 'Wallet & Withdrawals']);
        VendorTutorial::factory()->draft()->create(['title' => 'Draft marketplace tour', 'category' => 'Marketplace & Affiliates']);
        VendorTutorial::factory()->count(16)->create(['title' => 'Bulk item']);

        $this->get(route('admin.tutorials.index', ['q' => 'withdrawals']))->assertSee('Wallet withdrawals explained')->assertDontSee('Draft marketplace tour');
        $this->get(route('admin.tutorials.index', ['status' => 'draft']))->assertSee('Draft marketplace tour')->assertDontSee('Wallet withdrawals explained');
        $this->get(route('admin.tutorials.index', ['category' => 'Marketplace & Affiliates']))->assertSee('Draft marketplace tour')->assertDontSee('Wallet withdrawals explained');
        $this->get(route('admin.tutorials.index', ['q' => 'zzz-nothing']))->assertSee('No tutorials match these filters');

        $response = $this->get(route('admin.tutorials.index'));
        $this->assertSame(15, $response->viewData('tutorials')->count());
        $this->assertSame(18, $response->viewData('tutorials')->total());
        $this->get(route('admin.tutorials.index', ['page' => 2]))->assertOk();
    }

    public function test_search_treats_like_wildcards_literally(): void
    {
        $this->actingAsAdminGuard();
        VendorTutorial::factory()->create(['title' => 'Plain title']);

        $this->get(route('admin.tutorials.index', ['q' => '%']))->assertSee('No tutorials match these filters');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAsAdminGuard();

        $this->post(route('admin.tutorials.store'), [])
            ->assertSessionHasErrors(['title', 'description', 'youtube_url', 'category', 'status']);

        $this->post(route('admin.tutorials.store'), $this->validPayload(['category' => 'Made up', 'status' => 'archived', 'duration' => '99:99:99', 'display_order' => '-1', 'title' => str_repeat('a', 151)]))
            ->assertSessionHasErrors(['category', 'status', 'duration', 'display_order', 'title']);

        $this->assertDatabaseCount('vendor_tutorials', 0);
    }

    public function test_accepted_duration_formats(): void
    {
        $this->actingAsAdminGuard();

        foreach (['4:35', '04:35', '1:02:30', '59:59'] as $d) {
            $this->post(route('admin.tutorials.store'), $this->validPayload(['duration' => $d]))->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('vendor_tutorials', 4);
    }

    public function test_form_redisplays_after_validation_errors_with_empty_fields(): void
    {
        $this->actingAsAdminGuard();

        // Empty fields come back from old() as null; the page (and its live preview) must still render.
        $this->from(route('admin.tutorials.create'))
            ->followingRedirects()
            ->post(route('admin.tutorials.store'), $this->validPayload(['title' => '', 'youtube_url' => 'https://vimeo.com/1', 'category' => '', 'duration' => '']))
            ->assertOk()
            ->assertSee('Please fix the highlighted fields below.')
            ->assertSee('The title field is required.')
            ->assertSee("urlInitial: 'https:\\/\\/vimeo.com\\/1'", false)
            ->assertSee("title: '',", false);
    }

    public function test_list_shows_status_counts_and_publication_date(): void
    {
        $this->actingAsAdminGuard();
        VendorTutorial::factory()->count(2)->create(['published_at' => '2026-03-04 10:00:00']);
        VendorTutorial::factory()->draft()->create();

        $response = $this->get(route('admin.tutorials.index'));

        $this->assertSame(['total' => 3, 'published' => 2, 'draft' => 1], $response->viewData('stats'));
        $response->assertSee('04 Mar 2026')->assertSee('Not published')->assertSee('Delete this tutorial?');
    }
}
