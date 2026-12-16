<?php

namespace Tests\Feature;

use App\Livewire\MealPlanner;
use App\Models\Food;
use App\Models\User;
use Database\Seeders\FoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PlannerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private string $url;

    private array $line;

    private array $week = ['title' => 'Tuần thử', 'week_start' => '2026-12-14'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoodSeeder::class);
        $this->user = $this->member();
        $id = $this->actingAs($this->user)->postJson('/api/v1/meal-plans', $this->week)->assertCreated()->json('data.id');
        $this->url = '/api/v1/meal-plans/'.$id;
        $this->line = ['food_id' => Food::where('fdc_id', 169757)->sole()->id, 'day_offset' => 1, 'slot' => 'lunch', 'recipe' => 'Cơm gà', 'amount' => 150, 'unit' => 'g'];
    }

    public function test_shopping_merges_portions_and_persists_checkmarks_for_matching_quantities(): void
    {
        $url = $this->url.'/shopping';
        $this->postJson($this->url.'/items', $this->line)->assertCreated();
        $data = ['day_offset' => 2, 'unit' => 'serving', 'amount' => 2] + $this->line;
        $id = $this->postJson($this->url.'/items', $data)->assertCreated()->json('data.id');
        $key = $this->getJson($url)->assertJsonCount(1, 'data')->assertJsonPath('data.0.amount', '350')->assertJsonPath('data.0.unit', 'g')->json('data.0.key');
        $this->putJson($url, ['key' => $key, 'checked' => true])->assertNoContent();
        $this->get(substr($url, 7))->assertOk()->assertSee('Đã mua 1/1');
        $this->patchJson($this->url.'/items/'.$id, ['amount' => 1])->assertOk();
        $this->getJson($url)->assertJsonPath('data.0.checked', false)->assertJsonPath('data.0.amount', '250');
        $this->putJson($url, ['key' => $key, 'checked' => true])->assertJsonValidationErrors('key');
        $this->actingAs($this->member())->getJson($url)->assertNotFound();
        $this->putJson($url, ['key' => $key, 'checked' => true])->assertNotFound();
    }

    public function test_shopping_separates_incompatible_units_and_preserves_old_conversion(): void
    {
        $food = ['name' => 'Sữa thử', 'preparation' => 'Lỏng', 'base_unit' => 'ml', 'source' => 'Nhãn thử', 'serving_size' => 75, 'serving_label' => 'Cốc', 'basis_qty' => 100, 'kcal' => 90, 'protein_g' => 1, 'fat_g' => 2, 'carbs_g' => 3];
        $id = $this->postJson('/api/v1/foods', $food)->assertCreated()->json('data.id');
        $data = ['food_id' => $id, 'unit' => 'serving', 'amount' => 2] + $this->line;
        $this->postJson($this->url.'/items', $data)->assertCreated();
        $this->putJson('/api/v1/foods/'.$id, ['base_unit' => 'g'] + $food)->assertOk();
        $this->postJson($this->url.'/items', $data)->assertCreated();
        $this->putJson('/api/v1/foods/'.$id, ['density_g_ml' => 1.2] + $food)->assertOk();
        $this->postJson($this->url.'/items', $data)->assertCreated();
        $this->getJson($this->url.'/shopping')->assertJsonCount(2, 'data')->assertJsonFragment(['amount' => '150', 'unit' => 'ml'])->assertJsonFragment(['amount' => '330', 'unit' => 'g']);
    }

    public function test_explicit_confirmation_actual_amount_skip_and_replay(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 15)->setTime(10, 0));
        $first = $this->postJson($this->url.'/items', $this->line)->json('data.id');
        $second = $this->postJson($this->url.'/items', $this->line)->json('data.id');
        $this->get(substr($this->url, 7).'/review?day_offset=1&slot=lunch')->assertOk()->assertSee('Lượng thực tế');
        $copy = $this->url.'/copy-to-diary';
        $payload = ['request_uuid' => (string) Str::uuid(), 'slot' => 'lunch', 'day_offset' => 1, 'items' => [
            ['item_id' => $first, 'amount' => 100, 'unit' => 'g'], ['item_id' => $second, 'amount' => 150, 'unit' => 'g', 'skip' => true],
        ]];
        $this->postJson($copy, $payload)->assertJsonValidationErrors('confirmed');
        $payload['confirmed'] = true;
        $this->postJson($copy, ['day_offset' => 2] + $payload)->assertJsonValidationErrors('day_offset');
        $this->postJson($copy, ['slot' => 'dinner'] + $payload)->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('meal_logs', 0);
        $this->postJson($copy, $payload)->assertCreated()->assertJsonCount(1, 'data.items');
        $this->postJson($copy, $payload)->assertCreated();
        $payload['request_uuid'] = (string) Str::uuid();
        $this->postJson($copy, $payload)->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('meal_log_items', 1);
        $this->getJson('/api/v1/dashboard?date=2026-12-15')->assertJsonPath('data.totals.kcal', 130);
        $this->getJson($this->url)->assertJsonPath('data.totals.kcal', 390);
        $this->actingAs($this->member())->postJson($copy, $payload)->assertNotFound();
    }

    public function test_frozen_source_and_transactional_failure(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 16));
        $food = ['name' => 'Sữa thử', 'preparation' => 'Lỏng', 'base_unit' => 'ml', 'source' => 'Nhãn thử', 'serving_size' => 75, 'serving_label' => 'Cốc', 'basis_qty' => 100, 'kcal' => 90, 'protein_g' => 1, 'fat_g' => 2, 'carbs_g' => 3];
        $id = $this->postJson('/api/v1/foods', $food)->json('data.id');
        $first = $this->postJson($this->url.'/items', ['food_id' => $id, 'amount' => 1, 'unit' => 'serving'] + $this->line)->json('data.id');
        $second = $this->postJson($this->url.'/items', $this->line)->json('data.id');
        $this->putJson('/api/v1/foods/'.$id, ['kcal' => 210, 'serving_size' => 200] + $food)->assertOk();
        $this->patchJson($this->url.'/items/'.$first, ['amount' => 2])->assertOk();
        $this->deleteJson('/api/v1/foods/'.$id)->assertNoContent();
        $payload = ['request_uuid' => (string) Str::uuid(), 'slot' => 'lunch', 'day_offset' => 1, 'confirmed' => true, 'items' => [
            ['item_id' => $first, 'amount' => 2, 'unit' => 'serving'], ['item_id' => $second, 'amount' => 50, 'unit' => 'ml'],
        ]];
        $copy = $this->url.'/copy-to-diary';
        $this->postJson($copy, $payload)->assertJsonValidationErrors('unit');
        foreach (['meal_logs', 'meal_log_items', 'write_requests'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $payload['items'][1]['unit'] = 'g';
        $this->postJson($copy, $payload)->assertCreated();
        $this->deleteJson($this->url)->assertNoContent();
        $this->getJson('/api/v1/dashboard?date=2026-12-15')->assertJsonPath('data.totals.kcal', 200);
    }

    public function test_moving_a_confirmed_line_preserves_the_original_diary_only(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 16));
        $id = $this->postJson($this->url.'/items', $this->line)->json('data.id');
        $payload = ['request_uuid' => (string) Str::uuid(), 'slot' => 'lunch', 'day_offset' => 1, 'confirmed' => true,
            'items' => [['item_id' => $id, 'amount' => 100, 'unit' => 'g']]];
        $this->postJson($this->url.'/copy-to-diary', $payload)->assertCreated();
        $newId = $this->patchJson($this->url.'/items/'.$id, ['slot' => 'dinner'])->assertOk()->json('data.id');
        $this->assertNotSame($id, $newId);
        $this->getJson($this->url)->assertJsonPath('data.days.1.meals.dinner.items.0.diary_entries_exists', false);
        $this->getJson('/api/v1/dashboard?date=2026-12-15')->assertJsonPath('data.slots.lunch.totals.kcal', 130)->assertJsonPath('data.slots.dinner.totals.kcal', 0);
        $this->assertDatabaseHas('meal_log_items', ['meal_plan_item_id' => $id]);
    }

    private function member(): User
    {
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);

        return $user;
    }

    public function test_grid_and_totals_follow_ingredient_changes(): void
    {
        $web = substr($this->url, 7);
        $this->get('/meal-plans')->assertOk();
        $this->get($web.'/edit-item?day=1&slot=lunch')->assertOk();
        Livewire::test(MealPlanner::class, ['original' => null, 'unit' => 'g'])->set('query', 'com trang')->call('choose', $this->line['food_id'])->assertSee('Đã chọn');
        $id = $this->postJson($this->url.'/items', $this->line)->assertCreated()->json('data.id');
        $this->get($web.'/edit-item/'.$id)->assertOk();
        $this->assertSame(21, substr_count($this->get($web)->assertOk()->getContent(), 'data-slot='));
        $this->getJson($this->url)->assertJsonCount(7, 'data.days')->assertJsonPath('data.days.1.meals.lunch.totals.kcal', 195)->assertJsonPath('data.totals.kcal', 195)->assertJsonPath('data.days.6.date', '2026-12-20');
        $url = $this->url.'/items/'.$id;
        $this->patchJson($url, ['amount' => 200])->assertOk();
        $this->getJson($this->url)->assertJsonPath('data.days.1.totals.kcal', 260);
        $this->patchJson($url, ['food_id' => Food::where('fdc_id', 171477)->sole()->id, 'day_offset' => 6])->assertOk();
        $this->getJson($this->url)->assertJsonPath('data.days.1.totals.kcal', 0)->assertJsonPath('data.days.6.totals.kcal', 330);
        $this->assertDatabaseCount('meal_logs', 0);
        $this->deleteJson($url)->assertNoContent();
        $this->getJson($this->url)->assertJsonPath('data.filled', 0);
    }

    public function test_ownership_dates_validation_and_restore(): void
    {
        $this->postJson('/api/v1/meal-plans', $this->week)->assertJsonValidationErrors('week_start');
        $this->postJson('/api/v1/meal-plans', ['week_start' => '2026-12-15'] + $this->week)->assertJsonValidationErrors('week_start');
        $this->postJson($this->url.'/items', ['amount' => -1, 'day_offset' => 7] + $this->line)->assertJsonValidationErrors(['amount', 'day_offset']);
        $this->postJson($this->url.'/items', $this->line)->assertCreated();
        $this->actingAs($this->member())->getJson($this->url)->assertNotFound();
        $this->postJson($this->url.'/items', $this->line)->assertNotFound();
        $this->deleteJson($this->url)->assertNotFound();
        $this->actingAs($this->user)->deleteJson($this->url)->assertNoContent();
        $this->getJson($this->url)->assertNotFound();
        $this->postJson('/api/v1/meal-plans', $this->week)->assertCreated();
        $this->getJson($this->url)->assertJsonPath('data.filled', 1);
    }
}
