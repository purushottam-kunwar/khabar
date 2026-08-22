<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Categories\Pages\ViewCategory;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_the_list_page_renders_categories(): void
    {
        $categories = Category::factory()->count(3)->create();

        Livewire::test(ListCategories::class)
            ->assertOk()
            ->assertCanSeeTableRecords($categories);
    }

    public function test_the_create_page_renders(): void
    {
        Livewire::test(CreateCategory::class)->assertOk();
    }

    public function test_the_edit_page_renders(): void
    {
        $category = Category::factory()->create();

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])->assertOk();
    }

    public function test_the_view_page_renders(): void
    {
        $category = Category::factory()->create();

        Livewire::test(ViewCategory::class, ['record' => $category->getRouteKey()])->assertOk();
    }

    public function test_creating_a_section_suggests_a_slug_from_the_title(): void
    {
        Livewire::test(CreateCategory::class)
            ->fillForm(['title' => 'Share Market'])
            ->assertFormSet(['slug' => 'share-market']);
    }

    public function test_a_duplicate_slug_is_rejected(): void
    {
        Category::factory()->create(['slug' => 'national']);

        Livewire::test(CreateCategory::class)
            ->fillForm(['title' => 'National', 'slug' => 'national', 'sort_order' => 0])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_a_section_holding_articles_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Article::factory()->for($category)->create();

        Livewire::test(ListCategories::class)
            ->assertActionDisabled(TestAction::make('delete')->table($category));
    }

    public function test_an_empty_section_can_be_deleted(): void
    {
        $category = Category::factory()->create();

        Livewire::test(ListCategories::class)
            ->assertActionEnabled(TestAction::make('delete')->table($category));
    }

    public function test_a_section_holding_articles_cannot_be_made_virtual(): void
    {
        $category = Category::factory()->create();
        Article::factory()->for($category)->create();

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->assertFormFieldDisabled('is_virtual');
    }

    public function test_an_empty_section_can_be_made_virtual(): void
    {
        $category = Category::factory()->create();

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->assertFormFieldEnabled('is_virtual');
    }

    public function test_virtual_sections_are_not_offered_when_filing_an_article(): void
    {
        Category::factory()->virtual()->create(['slug' => 'latest', 'title' => 'Latest']);
        Category::factory()->create(['slug' => 'national', 'title' => 'National']);

        // The article form's category select is built from this scope.
        $assignable = Category::assignable()->ordered()->pluck('title')->all();

        $this->assertSame(['National'], $assignable);
    }
}
