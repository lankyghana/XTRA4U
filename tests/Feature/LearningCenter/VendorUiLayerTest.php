<?php

namespace Tests\Feature\LearningCenter;

/**
 * The vendor shell's visual layer is a static stylesheet (public/build is committed and deploys do not run npm).
 * These checks make sure every vendor page still loads it and that the file ships with the app.
 */
class VendorUiLayerTest extends LearningCenterTestCase
{
    public function test_stylesheet_exists_and_is_scoped_to_the_vendor_shell(): void
    {
        $path = public_path('css/vendor-ui.css');

        $this->assertFileExists($path);
        $css = file_get_contents($path);
        $this->assertStringContainsString('main.vui', $css);
        $this->assertStringContainsString('header.vui', $css);
        // Never restyle bare elements outside the scoped shell.
        $this->assertDoesNotMatchRegularExpression('/^(body|html|input|table|select)\b/m', $css);
    }

    public function test_vendor_pages_link_the_stylesheet_and_mark_the_shell(): void
    {
        $this->actingAsVendor();

        foreach (['vendor.dashboard', 'vendor.tutorials.index', 'vendor.orders.index', 'vendor.settings.index'] as $name) {
            $this->get(route($name))
                ->assertOk()
                ->assertSee('/css/vendor-ui.css?v=', false)
                ->assertSee('<main class="vui ', false)
                ->assertSee('<header class="vui ', false);
        }
    }

    public function test_admin_pages_do_not_load_the_vendor_stylesheet(): void
    {
        $this->actingAsAdminGuard();

        $this->get(route('admin.tutorials.index'))
            ->assertOk()
            ->assertDontSee('vendor-ui.css');
    }
}
