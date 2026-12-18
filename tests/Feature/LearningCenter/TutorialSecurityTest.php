<?php

namespace Tests\Feature\LearningCenter;

use App\Models\VendorTutorial;
use Illuminate\Support\Facades\Schema;

class TutorialSecurityTest extends LearningCenterTestCase
{
    public function test_vendor_cannot_create_modify_publish_or_delete_tutorials(): void
    {
        $this->actingAsVendor();
        $draft = VendorTutorial::factory()->draft()->create(['title' => 'Untouched']);

        $this->post(route('admin.tutorials.store'), $this->validPayload())->assertRedirect(route('admin.login'));
        $this->put(route('admin.tutorials.update', $draft), $this->validPayload(['title' => 'Changed']))->assertRedirect(route('admin.login'));
        $this->post(route('admin.tutorials.publish', $draft))->assertRedirect(route('admin.login'));
        $this->patch(route('admin.tutorials.update', $draft), ['status' => 'published'])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.tutorials.destroy', $draft))->assertRedirect(route('admin.login'));

        $fresh = $draft->fresh();
        $this->assertSame('Untouched', $fresh->title);
        $this->assertSame('draft', $fresh->status);
        $this->assertNull($fresh->deleted_at);
        $this->assertDatabaseCount('vendor_tutorials', 1);
    }

    public function test_vendor_routes_are_read_only(): void
    {
        $this->actingAsVendor();
        $t = VendorTutorial::factory()->create();

        $this->post('/vendor/tutorials', $this->validPayload())->assertStatus(405);
        $this->put(route('vendor.tutorials.show', $t->id), ['status' => 'draft'])->assertStatus(405);
        $this->delete(route('vendor.tutorials.show', $t->id))->assertStatus(405);
        $this->post(route('vendor.tutorials.show', $t->id), ['status' => 'draft'])->assertStatus(405);

        $this->assertSame('published', $t->fresh()->status);
    }

    public function test_every_tutorial_route_is_behind_the_expected_middleware(): void
    {
        foreach (app('router')->getRoutes() as $route) {
            $name = (string) $route->getName();
            $middleware = $route->gatherMiddleware();

            if (str_starts_with($name, 'admin.tutorials.')) {
                $this->assertContains('admin.only', $middleware, $name);
            }
            if (str_starts_with($name, 'vendor.tutorials.')) {
                $this->assertContains('vendor.approved', $middleware, $name);
            }
        }
    }

    public function test_manipulated_video_id_cannot_create_an_arbitrary_embed(): void
    {
        $this->actingAsVendor();
        $t = VendorTutorial::factory()->videoId(self::GOOD_ID)->create();

        // Query-string / path tampering does not influence the embed source.
        $response = $this->get(route('vendor.tutorials.show', ['tutorial' => $t->id, 'youtube_video_id' => 'AAAAAAAAAAA', 'embed' => 'https://evil.example', 'v' => 'BBBBBBBBBBB']));

        $response->assertOk()->assertSee('https://www.youtube-nocookie.com/embed/'.self::GOOD_ID, false);
        $content = $response->getContent();
        $this->assertStringNotContainsString('AAAAAAAAAAA', $content);
        $this->assertStringNotContainsString('BBBBBBBBBBB', $content);
        $this->assertStringNotContainsString('evil.example', $content);
        preg_match_all('/<iframe[^>]*\ssrc="([^"]+)"/', $content, $m);
        $this->assertSame(['https://www.youtube-nocookie.com/embed/'.self::GOOD_ID.'?rel=0'], $m[1]);
    }

    public function test_title_and_description_are_escaped_everywhere(): void
    {
        $payload = '<script>alert("x")</script><img src=x onerror=alert(1)>';
        $t = VendorTutorial::factory()->create(['title' => $payload, 'description' => $payload]);

        $this->actingAsVendor();
        foreach ([route('vendor.tutorials.index'), route('vendor.tutorials.show', $t->id), route('vendor.dashboard')] as $url) {
            $body = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('<script>alert("x")</script>', $body, $url);
            $this->assertStringNotContainsString('<img src=x onerror', $body, $url);
        }
        $this->get(route('vendor.tutorials.show', $t->id))->assertSee(e($payload), false);

        $this->flushSession();
        $this->app['auth']->guard('vendor')->logout();
        $this->actingAsAdminGuard();
        foreach ([route('admin.tutorials.index'), route('admin.tutorials.edit', $t), route('admin.tutorials.preview', $t)] as $url) {
            $body = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('<script>alert("x")</script>', $body, $url);
            $this->assertStringNotContainsString('<img src=x onerror', $body, $url);
        }
    }

    public function test_deleted_tutorials_are_not_displayed_anywhere_to_vendors(): void
    {
        $this->actingAsVendor();
        $t = VendorTutorial::factory()->featured()->create(['title' => 'Gone']);
        $t->delete();

        $this->get(route('vendor.tutorials.index'))->assertDontSee('Gone');
        $this->get(route('vendor.dashboard'))->assertDontSee('Gone');
        $this->get(route('vendor.tutorials.show', $t->id))->assertNotFound();
    }

    public function test_vendor_pages_do_not_expose_admin_only_information(): void
    {
        $this->actingAsVendor();
        $t = VendorTutorial::factory()->create(['created_by' => 'admin:77', 'updated_by' => 'admin:78']);

        foreach ([route('vendor.tutorials.index'), route('vendor.tutorials.show', $t->id)] as $url) {
            $body = $this->get($url)->getContent();
            $this->assertStringNotContainsString('admin:77', $body);
            $this->assertStringNotContainsString('admin:78', $body);
            $this->assertStringNotContainsString('/admin/tutorials', $body);
            $this->assertStringNotContainsString('created_by', $body);
        }
    }

    public function test_dashboard_still_renders_if_the_table_is_missing(): void
    {
        $this->actingAsVendor();
        Schema::drop('vendor_tutorials');

        $this->get(route('vendor.dashboard'))->assertOk()->assertDontSee('Learn How to Use XTRA4U');
    }
}
