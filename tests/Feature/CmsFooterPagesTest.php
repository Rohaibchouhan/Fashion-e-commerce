<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CmsFooterPagesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Clear pages in transaction
        Page::query()->delete();
    }

    protected function createAdminUser(): User
    {
        $role = \App\Models\Role::firstOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Administrator', 'description' => 'Full access']
        );

        $user = User::factory()->create([
            'status' => 'active',
        ]);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_can_get_footer_pages_ordered_by_sort_order(): void
    {
        // 1. Page with rank 2
        Page::create([
            'title' => 'Terms & Conditions',
            'slug' => 'terms-conditions',
            'content' => '<p>Terms content</p>',
            'is_published' => true,
            'show_in_footer' => true,
            'sort_order' => 2,
        ]);

        // 2. Page with rank 1 (should appear first)
        Page::create([
            'title' => 'Privacy Policy',
            'slug' => 'privacy-policy',
            'content' => '<p>Privacy content</p>',
            'is_published' => true,
            'show_in_footer' => true,
            'sort_order' => 1,
        ]);

        // 3. Draft page with footer=true (should NOT appear)
        Page::create([
            'title' => 'Draft Policy',
            'slug' => 'draft-policy',
            'content' => '<p>Draft</p>',
            'is_published' => false,
            'show_in_footer' => true,
            'sort_order' => 0,
        ]);

        // 4. Published page with footer=false (should NOT appear)
        Page::create([
            'title' => 'Hidden Page',
            'slug' => 'hidden-page',
            'content' => '<p>Hidden</p>',
            'is_published' => true,
            'show_in_footer' => false,
            'sort_order' => 0,
        ]);

        $response = $this->getJson('/api/v1/content/footer-pages');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(2, 'data');

        $data = $response->json('data');

        // First item must be Privacy Policy (sort_order: 1)
        $this->assertEquals('Privacy Policy', $data[0]['title']);
        $this->assertEquals('privacy-policy', $data[0]['slug']);
        $this->assertEquals(1, $data[0]['sort_order']);
        $this->assertEquals('/policies/privacy', $data[0]['url']);

        // Second item must be Terms & Conditions (sort_order: 2)
        $this->assertEquals('Terms & Conditions', $data[1]['title']);
        $this->assertEquals('terms-conditions', $data[1]['slug']);
        $this->assertEquals(2, $data[1]['sort_order']);
        $this->assertEquals('/policies/terms', $data[1]['url']);
    }

    public function test_custom_slug_resolves_to_pages_slug_url(): void
    {
        Page::create([
            'title' => 'Sustainability Charter',
            'slug' => 'sustainability-charter',
            'content' => '<p>Sustainability</p>',
            'is_published' => true,
            'show_in_footer' => true,
            'sort_order' => 10,
        ]);

        $response = $this->getJson('/api/v1/content/footer-pages');

        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(1, $data);
        $this->assertEquals('/pages/sustainability-charter', $data[0]['url']);
    }

    public function test_admin_can_create_page_with_footer_settings(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->post('/admin/cms/pages', [
            'title' => 'Cookie Guidelines',
            'slug' => 'cookie-guidelines',
            'content' => '<p>Cookie details</p>',
            'show_in_footer' => '1',
            'sort_order' => 5,
            'action' => 'publish',
        ]);

        $response->assertRedirect('/admin/cms/pages');

        $this->assertDatabaseHas('pages', [
            'slug' => 'cookie-guidelines',
            'show_in_footer' => 1,
            'sort_order' => 5,
            'is_published' => 1,
        ]);
    }

    public function test_admin_can_update_page_footer_settings(): void
    {
        $admin = $this->createAdminUser();

        $page = Page::create([
            'title' => 'Return Policy',
            'slug' => 'return-policy',
            'content' => '<p>Original</p>',
            'show_in_footer' => true,
            'sort_order' => 1,
            'is_published' => true,
        ]);

        $response = $this->actingAs($admin)->post("/admin/cms/pages/{$page->id}/update", [
            'title' => 'Return Policy Updated',
            'slug' => 'return-policy',
            'content' => '<p>Updated</p>',
            'show_in_footer' => '0',
            'sort_order' => 99,
            'action' => 'publish',
        ]);

        $response->assertRedirect('/admin/cms/pages');

        $page->refresh();
        $this->assertFalse($page->show_in_footer);
        $this->assertEquals(99, $page->sort_order);
    }

    public function test_empty_footer_pages_returns_empty_array(): void
    {
        $response = $this->getJson('/api/v1/content/footer-pages');

        $response->assertStatus(200)
            ->assertExactJson([
                'success' => true,
                'data' => [],
            ]);
    }
}
