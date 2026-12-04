<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Portal page /categories/{id}: category details, subcategories, seasons. */
class CategoryShowPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_shows_subcategories_seasons_and_counts()
    {
        $admin = $this->userWithRole('Super Admin');
        $categoryId = DB::table('category')->insertGetId(['name' => 'Music', 'thumbnailUrl' => '/uploads/c.png', 'uploader' => $admin->id]);
        $subId = DB::table('sub_category')->insertGetId([
            'categoryId' => $categoryId, 'name' => 'Malawi Sounds', 'description' => 'Local hits',
            'thumbnailUrl' => '/uploads/s.png', 'uploader' => $admin->id,
        ]);
        $seasonId = DB::table('seasons')->insertGetId(['subcategoryId' => $subId, 'uploader' => $admin->id, 'season_number' => 1, 'name' => 'First Sound']);
        DB::table('programs')->insert([
            'categoryId' => $categoryId, 'subcategoryId' => $subId, 'seasonId' => $seasonId,
            'title' => 'Episode 1', 'description' => 'x', 'videoUrl' => '/uploads/v.mp4',
        ]);

        $this->signInAs($admin)->get("/categories/{$categoryId}")
            ->assertOk()
            ->assertSee('Malawi Sounds')
            ->assertSee('Local hits')
            ->assertSee('First Sound')
            ->assertSee('S1')
            ->assertSee('1 subcategory')
            ->assertSee('1 season')
            ->assertSee('1 program')
            ->assertSee('data-next="2"', false); // next season number suggested
    }

    public function test_empty_category_shows_a_prompt()
    {
        $admin = $this->userWithRole('Super Admin');
        $categoryId = DB::table('category')->insertGetId(['name' => 'Drama', 'uploader' => $admin->id]);

        $this->signInAs($admin)->get("/categories/{$categoryId}")
            ->assertOk()
            ->assertSee('No subcategories in Drama yet.');
    }

    public function test_missing_category_is_404()
    {
        $this->signInAs($this->userWithRole('Super Admin'))->get('/categories/999999')->assertNotFound();
    }

    public function test_season_requires_a_valid_number_and_subcategory()
    {
        $admin = $this->userWithRole('Super Admin');

        $this->signInAs($admin)->from('/categories')
            ->post('/store-season', ['name' => 'S', 'season_number' => 'abc', 'subcategoryId' => 999999])
            ->assertSessionHasErrors(['season_number', 'subcategoryId']);
        $this->assertSame(0, DB::table('seasons')->count());
    }
}
