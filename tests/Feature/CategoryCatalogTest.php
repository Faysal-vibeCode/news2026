<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\NavigationItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\CategoryCmsService;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_categories_and_menu_are_localized_and_retryable(): void
    {
        $owner = $this->owner();
        $endpoint = route('admin.categories.reference-catalog');
        $this->get('/categories')->assertOk()->assertSee('There are no active categories.');
        $this->post($endpoint)->assertRedirect(route('admin.login'));
        $editor = User::factory()->create();
        $role = Role::where('key', 'editor')->sole();
        $role->permissions()->attach(Permission::where('key', 'articles.manage')->sole());
        $editor->roles()->attach($role);
        $this->actingAs($editor)->post($endpoint)->assertForbidden();

        $this->actingAs($owner)->get('/admin/categories')->assertOk()->assertSee('Add reference categories and menu');
        $this->post($endpoint)->assertSessionHas('status', 'Added 5 categories, 10 translations and 16 header links.');
        $this->assertDatabaseCount('categories', 5);
        $this->assertDatabaseCount('category_translations', 10);
        $this->assertDatabaseCount('navigation_items', 16);

        $slugs = ['ai-news', 'technology', 'business', 'sports', 'entertainment'];
        $overview = $this->get('/admin')->assertOk()->assertSee('id="count-categories">5', false);
        foreach (Category::orderBy('sort_order')->get() as $category) {
            $overview->assertSee('href="'.route('admin.categories.edit', $category).'">'.$category->default_name.'</a>', false);
        }
        $home = $this->get('/')->assertOk()->assertSeeInOrder(array_map(fn ($slug) => '/category/'.$slug, $slugs), false);
        $home->assertSee('href="'.route('categories.index').'"', false);
        foreach (['hero', 'categories', 'stories', 'news', 'latest-news', 'all-news'] as $section) {
            $home->assertSee('data-section="'.$section.'"', false);
        }
        foreach ($slugs as $slug) {
            $this->get('/category/'.$slug)->assertOk()->assertSee('No published articles are in this category.');
            $this->get('/category/'.$slug.'?locale=bn')->assertOk()->assertSee('এই বিভাগে কোনো প্রকাশিত সংবাদ নেই।');
        }
        $this->get('/categories')->assertOk()->assertSeeInOrder(['AI News', 'Technology', 'Business', 'Sports', 'Entertainment'])
            ->assertSee('<h1>Categories</h1>', false);
        $this->get('/categories?locale=bn')->assertOk()->assertSee('<h1>বিভাগ</h1>', false)
            ->assertSee('/category/technology?locale=bn', false);

        $link = NavigationItem::where('locale', 'en')->where('url', '/category/sports')->sole();
        $link->update(['label' => 'Sports Desk', 'is_enabled' => false, 'sort_order' => 91]);
        $this->post($endpoint)->assertSessionHas('status', 'Reference categories and header are already configured.');
        $this->assertDatabaseCount('navigation_items', 16);
        $this->assertDatabaseHas('navigation_items', ['id' => $link->id, 'label' => 'Sports Desk', 'is_enabled' => false, 'sort_order' => 91]);
    }

    public function test_category_and_navigation_forms_validate_and_public_links_follow_saved_visibility(): void
    {
        $this->actingAs($this->owner())->post(route('admin.categories.reference-catalog'))->assertSessionHasNoErrors();
        $technology = Category::where('slug', 'technology')->sole();
        $update = route('admin.categories.update', $technology);
        $fields = [
            'version' => CategoryCmsService::version($technology),
            'locale' => 'en', 'name' => 'Technology', 'slug' => 'business', 'sort_order' => 20,
            'is_active' => 1, 'translation_active' => 1,
        ];
        $this->put($update, $fields)->assertSessionHasErrors('slug');
        $this->put($update, array_replace($fields, ['name' => '<b>Technology</b>', 'slug' => '../invalid', 'sort_order' => -1]))
            ->assertSessionHasErrors(['name', 'slug', 'sort_order']);
        $this->get('/category/technology?page=0')->assertBadRequest();
        $this->get('/category/technology?page=2')->assertNotFound();

        $this->put($update, array_replace($fields, ['name' => 'Science and Technology', 'slug' => 'science-tech', 'description' => 'Research & innovation']))
            ->assertSessionHasNoErrors();
        $this->get('/category/technology')->assertNotFound();
        $this->get('/category/science-tech')->assertOk()->assertSee('Science and Technology');
        $this->get('/categories')->assertOk()->assertSee('Research & innovation')->assertSee('/category/science-tech')->assertDontSee('/category/technology');
        $this->get('/categories?locale=bn')->assertOk()->assertSee('/category/technology?locale=bn', false);
        $this->assertDatabaseHas('navigation_items', ['locale' => 'en', 'url' => '/category/science-tech']);

        $fields['version'] = CategoryCmsService::version($technology);
        $this->put($update, array_replace($fields, ['slug' => 'science-tech', 'is_active' => 0]))->assertSessionHasNoErrors();
        $this->get('/category/science-tech')->assertNotFound();
        $this->get('/categories')->assertOk()->assertDontSee('/category/science-tech');
        $this->get('/categories?locale=bn')->assertOk()->assertDontSee('/category/technology');

        $destination = ['menu_group' => 'header', 'locale' => 'en', 'label' => 'Extra item', 'destination_type' => 'category', 'is_enabled' => 1];
        $navigation = route('admin.settings.navigation.store');
        $this->post($navigation, $destination + ['category_slug' => 'science-tech'])->assertSessionHasErrors('category_slug');
        $this->post($navigation, $destination + ['category_slug' => '../invalid'])->assertSessionHasErrors('category_slug');
        $this->post($navigation, array_replace($destination, ['destination_type' => 'route', 'route_key' => 'missing']))
            ->assertSessionHasErrors('route_key');
    }

    private function owner(): User
    {
        $this->seed(FoundationReferenceSeeder::class);
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::where('key', 'owner')->sole());

        return $owner;
    }
}
