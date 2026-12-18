<?php

namespace Tests\Feature\LearningCenter;

use App\Models\VendorTutorial;

class TutorialUrlSecurityTest extends LearningCenterTestCase
{
    public function test_invalid_and_foreign_urls_are_rejected_with_a_clear_message(): void
    {
        $this->actingAsAdminGuard();

        $bad = [
            'not a url',
            'https://vimeo.com/123456',
            'https://evil.example/watch?v=dQw4w9WgXcQ',
            'https://www.youtube.com/watch?v=short',
            'https://www.youtube.com/playlist?list=PL1234567890abcdef',
            'https://www.youtube.com/embed/videoseries?list=PL1234567890abcdef',
            'javascript:alert(1)',
        ];

        foreach ($bad as $url) {
            $this->from(route('admin.tutorials.create'))
                ->post(route('admin.tutorials.store'), $this->validPayload(['youtube_url' => $url]))
                ->assertRedirect(route('admin.tutorials.create'))
                ->assertSessionHasErrors('youtube_url');
        }

        $this->assertDatabaseCount('vendor_tutorials', 0);

        $this->followingRedirects()
            ->from(route('admin.tutorials.create'))
            ->post(route('admin.tutorials.store'), $this->validPayload(['youtube_url' => 'https://vimeo.com/1']))
            ->assertSee('Enter a valid YouTube video link');
    }

    public function test_iframe_html_is_rejected(): void
    {
        $this->actingAsAdminGuard();

        foreach ([
            '<iframe width="560" src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>',
            '<iframe src="https://evil.example/phish"></iframe>',
            '"><script>alert(1)</script>',
        ] as $html) {
            $this->post(route('admin.tutorials.store'), $this->validPayload(['youtube_url' => $html]))->assertSessionHasErrors('youtube_url');
        }

        $this->assertDatabaseCount('vendor_tutorials', 0);
    }

    public function test_client_supplied_video_id_and_server_fields_are_ignored(): void
    {
        $admin = $this->actingAsAdminGuard();

        $this->post(route('admin.tutorials.store'), $this->validPayload([
            'youtube_video_id' => 'AAAAAAAAAAA',
            'embed_url' => 'https://evil.example/x',
            'published_at' => '2001-01-01 00:00:00',
            'created_by' => 'admin:999',
            'id' => 4242,
        ]))->assertSessionHasNoErrors();

        $t = VendorTutorial::firstOrFail();
        $this->assertSame(self::GOOD_ID, $t->youtube_video_id);
        $this->assertNull($t->published_at);
        $this->assertSame('admin:'.$admin->id, $t->created_by);
        $this->assertNotSame(4242, $t->id);
    }

    public function test_update_cannot_swap_in_a_client_video_id(): void
    {
        $this->actingAsAdminGuard();
        $t = VendorTutorial::factory()->videoId(self::GOOD_ID)->create();

        $this->put(route('admin.tutorials.update', $t), $this->validPayload(['youtube_url' => $t->youtube_url, 'youtube_video_id' => 'ZZZZZZZZZZZ']));

        $this->assertSame(self::GOOD_ID, $t->fresh()->youtube_video_id);
    }

    public function test_a_corrupted_stored_id_never_produces_an_embed(): void
    {
        $t = new VendorTutorial(['title' => 'x']);
        $t->youtube_video_id = '"><script>alert(1)</script>';

        $this->assertNull($t->embed_url);
        $this->assertNull($t->thumbnail_url);
        $this->assertNull($t->watch_url);
    }
}
