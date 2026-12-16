<?php

namespace Tests\Feature;

use App\Livewire\FoodSearch;
use App\Models\Food;
use App\Models\User;
use Database\Seeders\FoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FoodTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_search_and_favorites(): void
    {
        $this->seed(FoodSeeder::class);
        $this->seed(FoodSeeder::class);
        $this->assertDatabaseCount('foods', 22);
        $this->assertDatabaseCount('food_nutrition', 22);
        $food = Food::where('fdc_id', 171477)->sole();
        $this->actingAs(User::factory()->create())->get('/foods')->assertOk();
        $this->get('/foods/create')->assertOk();
        $this->getJson('/api/v1/foods?q=uc%20ga')->assertJsonPath('data.0.name', 'Ức gà');
        Livewire::test(FoodSearch::class)->set('query', 'ỨC GÀ')->assertSee('Ức gà')
            ->assertSee('https://fdc.nal.usda.gov/food-search?query=171477')
            ->assertSee($food->nutrition->source_ref)
            ->call('toggle', $food->id)->set('favorites', true)->assertSee('Ức gà');
        $this->getJson('/api/v1/foods?favorite=1')->assertJsonCount(1, 'data');
        $this->deleteJson('/api/v1/foods/'.$food->id.'/favorite')->assertNoContent();
        $this->deleteJson('/api/v1/foods/'.$food->id)->assertForbidden();
    }

    public function test_private_food_versions_and_authorization(): void
    {
        $user = User::factory()->create();
        $data = ['name' => 'Mẫu thử', 'preparation' => 'Sống', 'base_unit' => 'ml', 'source' => 'Nhãn thử', 'serving_size' => 75, 'serving_label' => 'Hộp', 'basis_qty' => 100, 'kcal' => 90, 'protein_g' => 1, 'fat_g' => 2, 'carbs_g' => 3];
        $this->actingAs($user)->postJson('/api/v1/foods', [])->assertJsonValidationErrors(['source', 'kcal']);
        $this->postJson('/api/v1/foods', $data)->assertCreated();
        $food = $user->foods()->sole();
        $url = '/api/v1/foods/'.$food->id;
        $this->get('/foods/'.$food->id.'/edit')->assertOk();
        $data['kcal'] = 80;
        $this->putJson($url, $data)->assertJsonPath('data.nutrition.version', 2);
        $this->assertEquals(90, $food->versions()->oldest('id')->first()->kcal);
        $this->actingAs(User::factory()->create())->getJson('/api/v1/foods')->assertJsonCount(0, 'data');
        $this->getJson($url)->assertForbidden();
        $this->putJson($url, $data)->assertForbidden();
        $this->putJson($url.'/favorite')->assertForbidden();
        $this->actingAs($user)->deleteJson($url)->assertNoContent();
        $this->assertSoftDeleted($food);
    }
}
