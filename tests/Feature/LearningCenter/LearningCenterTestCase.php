<?php

namespace Tests\Feature\LearningCenter;

use App\Models\Admin;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class LearningCenterTestCase extends TestCase
{
    use RefreshDatabase;

    protected const GOOD_URL = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';

    protected const GOOD_ID = 'dQw4w9WgXcQ';

    protected function actingAsAdminGuard(): Admin
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        return $admin;
    }

    protected function actingAsRoleAdminUser(): User
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user, 'web');

        return $user;
    }

    protected function actingAsVendor(bool $approved = true): Vendor
    {
        $vendor = Vendor::factory()->create(['is_approved' => $approved]);
        $this->actingAs($vendor, 'vendor');

        return $vendor;
    }

    /** @return array<string, mixed> */
    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'How to place your first order',
            'description' => "Step one.\nStep two.",
            'youtube_url' => self::GOOD_URL,
            'category' => 'Getting Started',
            'duration' => '04:35',
            'is_featured' => '0',
            'display_order' => '0',
            'status' => 'draft',
        ], $overrides);
    }
}
