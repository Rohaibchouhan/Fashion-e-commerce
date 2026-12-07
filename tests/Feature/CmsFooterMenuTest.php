<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Category;
use App\Models\FooterLink;
use App\Models\Page;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CmsFooterMenuTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        FooterLink::query()->delete();
        Page::query()->delete();
    }

    protected function createAdminUser(): User
    {
        $role = Role::firstOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Administrator', 'description' => 'Full access']
        );

        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_public_page_api_resolves_published_and_blocks_draft_and_missing(): void
    {
        Page::create([
            'title' => 'Shipping & Returns Policy',
            'slug' => 'shipping-returns-policy',
            'content' => '<p>Published shipping rules</p>',
            'is_published' => true,
        ]);

        Page::create([
            'title' => 'Secret Draft Page',
            'slug' => 'secret-draft',
            'content' => '<p>Unpublished</p>',
            'is_published' => false,
        ]);

        $this->getJson('/api/v1/content/pages/shipping-returns-policy')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.slug', 'shipping-returns-policy');

        $this->getJson('/api/v1/content/pages/secret-draft')->assertStatus(404);
        $this->getJson('/api/v1/content/pages/non-existent-slug')->assertStatus(404);
    }

    public function test_page_live_url_uses_frontend_url_not_admin_url(): void
    {
        config(['app.frontend_url' => 'http://192.168.100.106:3000']);

        $page = Page::create([
            'title' => 'Shipping & Returns Policy',
            'slug' => 'shipping-returns-policy',
            'content' => '<p>Shipping</p>',
            'is_published' => true,
        ]);

        $this->assertEquals('http://192.168.100.106:3000/pages/shipping-returns-policy', $page->liveUrl());
    }

    public function test_page_placement_syncs_single_footer_link_without_duplicates(): void
    {
        $admin = $this->createAdminUser();

        // Create page with Help & Support placement
        $this->actingAs($admin)->post('/admin/cms/pages', [
            'title' => 'Sizing Concierge',
            'slug' => 'sizing-concierge',
            'content' => '<p>Size guide</p>',
            'placement' => 'help_support',
            'sort_order' => 4,
            'action' => 'publish',
        ])->assertRedirect('/admin/cms/pages');

        $page = Page::where('slug', 'sizing-concierge')->firstOrFail();
        $this->assertEquals('help_support', $page->placement);
        $this->assertEquals(1, FooterLink::where('page_id', $page->id)->count());

        // Move placement to Collection (must update same FooterLink, not create a 2nd one)
        $this->actingAs($admin)->put("/admin/cms/pages/{$page->id}/update", [
            'title' => 'Sizing Concierge',
            'slug' => 'sizing-concierge',
            'content' => '<p>Size guide</p>',
            'placement' => 'collection',
            'sort_order' => 2,
            'action' => 'publish',
        ])->assertRedirect('/admin/cms/pages');

        $page->refresh();
        $this->assertEquals('collection', $page->placement);
        $this->assertEquals(1, FooterLink::where('page_id', $page->id)->count());

        $menu = $this->getJson('/api/v1/content/footer-menu')->assertStatus(200)->json('data');
        $this->assertCount(1, $menu['collection']);
        $this->assertCount(0, $menu['help_support']);
        $this->assertEquals('/pages/sizing-concierge', $menu['collection'][0]['url']);

        // Set to Do Not Display in Navigation ('none')
        $this->actingAs($admin)->put("/admin/cms/pages/{$page->id}/update", [
            'title' => 'Sizing Concierge',
            'slug' => 'sizing-concierge',
            'content' => '<p>Size guide</p>',
            'placement' => 'none',
            'sort_order' => 2,
            'action' => 'publish',
        ])->assertRedirect('/admin/cms/pages');

        $this->assertEquals(0, FooterLink::where('page_id', $page->id)->count());
        $this->getJson('/api/v1/content/pages/sizing-concierge')->assertStatus(200);
    }

    public function test_draft_page_is_hidden_from_footer_menu_api(): void
    {
        $page = Page::create([
            'title' => 'Draft Policy',
            'slug' => 'draft-policy',
            'content' => '<p>Draft</p>',
            'is_published' => false,
            'show_in_footer' => true,
        ]);

        FooterLink::create([
            'label' => 'Draft Policy',
            'column' => 'policies',
            'link_type' => 'cms_page',
            'page_id' => $page->id,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $menu = $this->getJson('/api/v1/content/footer-menu')->assertStatus(200)->json('data');
        $this->assertCount(0, $menu['policies']);
    }

    public function test_footer_menu_supports_store_category_custom_and_preserves_targets_on_delete(): void
    {
        $admin = $this->createAdminUser();

        $category = Category::create([
            'name' => 'Linen Edit',
            'slug' => 'linen-edit',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $page = Page::create([
            'title' => 'Privacy Policy',
            'slug' => 'privacy-policy',
            'content' => '<p>Privacy</p>',
            'is_published' => true,
        ]);

        // Add Store Page link
        $this->actingAs($admin)->post('/admin/cms/footer-links', [
            'label' => 'Track Your Order',
            'column' => 'help_support',
            'link_type' => 'store_page',
            'store_route_key' => 'order-tracking',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect('/admin/cms/pages?tab=footer');

        // Add Category link
        $this->actingAs($admin)->post('/admin/cms/footer-links', [
            'label' => 'Linen Edit',
            'column' => 'collection',
            'link_type' => 'category',
            'category_id' => $category->id,
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect('/admin/cms/pages?tab=footer');

        // Add CMS Page link
        $this->actingAs($admin)->post('/admin/cms/footer-links', [
            'label' => 'Privacy Policy',
            'column' => 'policies',
            'link_type' => 'cms_page',
            'page_id' => $page->id,
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect('/admin/cms/pages?tab=footer');

        $menu = $this->getJson('/api/v1/content/footer-menu')->assertStatus(200)->json('data');
        $this->assertEquals('/shop?category=linen-edit', $menu['collection'][0]['url']);
        $this->assertEquals('/order-tracking', $menu['help_support'][0]['url']);
        $this->assertEquals('/policies/privacy', $menu['policies'][0]['url']);

        // Delete the CMS FooterLink -> underlying Page MUST still exist!
        $cmsLink = FooterLink::where('page_id', $page->id)->firstOrFail();
        $this->actingAs($admin)->delete("/admin/cms/footer-links/{$cmsLink->id}/delete")
            ->assertRedirect('/admin/cms/pages?tab=footer');

        $this->assertDatabaseHas('pages', ['id' => $page->id, 'slug' => 'privacy-policy']);
        $this->assertDatabaseMissing('footer_links', ['id' => $cmsLink->id]);
    }

    public function test_preview_requires_admin_auth_and_does_not_publish_draft(): void
    {
        $draft = Page::create([
            'title' => 'Internal Draft',
            'slug' => 'internal-draft',
            'content' => '<p>Draft body</p>',
            'is_published' => false,
        ]);

        // Unauthenticated visitor is redirected to login
        $this->get("/admin/cms/pages/{$draft->id}/preview")->assertRedirect('/admin/login');

        // Authenticated admin can view draft preview, and page remains draft
        $admin = $this->createAdminUser();
        $this->actingAs($admin)
            ->get("/admin/cms/pages/{$draft->id}/preview")
            ->assertStatus(200)
            ->assertSee('Internal Draft')
            ->assertSee('Draft body');

        $draft->refresh();
        $this->assertFalse($draft->is_published);
    }
}
