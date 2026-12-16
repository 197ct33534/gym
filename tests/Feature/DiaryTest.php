<?php

namespace Tests\Feature;

use App\Actions\SaveFood;
use App\Livewire\Diary;
use App\Models\Food;
use App\Models\MealLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class DiaryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Food $food;

    private array $data;

    private array $payload;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->owner->profile()->create(config('onboarding.profile') + ['age' => 28, 'age_as_of' => today(), 'activity_level' => 'light']);
        $this->actingAs($this->owner);
        $this->data = ['name' => 'Mẫu thử', 'preparation' => 'Chín', 'source' => 'Nhãn thử', 'base_unit' => 'g', 'serving_size' => 75, 'serving_label' => 'Hộp', 'basis_qty' => 100, 'kcal' => 110, 'protein_g' => 4, 'carbs_g' => 2, 'fat_g' => 3];
        $this->food = app(SaveFood::class)->handle($this->owner, $this->data);
        $this->payload = ['logged_on' => '2026-12-15', 'slot' => 'lunch', 'request_uuid' => (string) Str::uuid(), 'items' => [['food_id' => $this->food->id, 'unit' => 'serving', 'amount' => 2]]];
    }

    public function test_snapshot_survives_changes_to_the_catalog_and_duplicate_delivery(): void
    {
        $this->postJson('/api/v1/meals', $this->payload)->assertCreated();
        $this->postJson('/api/v1/meals', $this->payload)->assertCreated();
        $this->assertDatabaseCount('meal_log_items', 1);
        $item = MealLog::sole()->items()->sole();
        $this->assertEquals(165, $item->kcal);
        $this->payload['slot'] = 'dinner';
        $this->postJson('/api/v1/meals', $this->payload)->assertConflict();
        $this->data['serving_size'] = 150;
        $this->data['kcal'] = 250;
        app(SaveFood::class)->handle($this->owner, $this->data, $this->food);
        $this->assertEquals(165, $item->refresh()->kcal);
        $this->food->delete();
        $url = '/api/v1/items/'.$item->id;
        $this->patchJson($url, ['amount' => 1, 'unit' => 'serving'])->assertOk();
        $this->assertEquals(82.5, $item->refresh()->kcal);
        $this->deleteJson($url)->assertNoContent();
        $this->assertSoftDeleted($item);
    }

    public function test_append_targets_existing_meal_and_ignores_caller_slot(): void
    {
        $meal = $this->postJson('/api/v1/meals', $this->payload)->assertCreated()->json('data.id');
        $this->payload['slot'] = 'dinner';
        $this->payload['request_uuid'] = (string) Str::uuid();
        $url = '/api/v1/meals/'.$meal.'/items';
        $this->postJson($url, $this->payload)->assertCreated()->assertJsonCount(2, 'data.items')->assertJsonPath('data.slot', 'lunch');
        $this->assertDatabaseCount('meal_logs', 1);
        $other = User::factory()->create();
        $other->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);
        $this->actingAs($other)->postJson($url, $this->payload)->assertForbidden();
    }

    public function test_second_line_failure_rolls_back_everything(): void
    {
        $this->payload['items'][] = ['food_id' => $this->food->id, 'amount' => 10, 'unit' => 'ml'];
        $this->postJson('/api/v1/meals', $this->payload)->assertJsonValidationErrors('unit');
        foreach (['meal_logs', 'meal_log_items', 'write_requests'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->payload['items'][1]['unit'] = 'g';
        $this->postJson('/api/v1/meals', $this->payload)->assertCreated()->assertJsonCount(2, 'data.items');
    }

    public function test_photos_are_private_and_invalid_files_rejected(): void
    {
        Storage::fake('local');
        foreach ([UploadedFile::fake()->createWithContent('bad.jpg', 'not an image'), UploadedFile::fake()->image('large.jpg')->size(5121), UploadedFile::fake()->image('wide.jpg', 4100, 10)] as $file) {
            $this->postJson('/api/v1/meals', $this->payload + ['photo' => $file])->assertJsonValidationErrors('photo');
        }
        $this->postJson('/api/v1/meals', $this->payload + ['photo' => UploadedFile::fake()->image('good.png')])->assertCreated()->assertJsonMissingPath('data.photo_path');
        $meal = MealLog::sole();
        $this->get($meal->photo_url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $other = User::factory()->create();
        $other->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);
        $this->actingAs($other)->get($meal->photo_url)->assertForbidden();
        $this->deleteJson('/api/v1/items/'.$meal->items()->sole()->id)->assertForbidden();
        $this->postJson('/api/v1/meals', $this->payload)->assertJsonValidationErrors('items');
        $this->getJson('/api/v1/meals?date=2026-12-15')->assertJsonCount(0, 'data');
        $this->actingAs($this->owner)->deleteJson($meal->photo_url)->assertNoContent();
        Storage::disk('local')->assertMissing($meal->photo_path);
    }

    public function test_diary_search_add_remove_and_web_form(): void
    {
        $this->get('/diary')->assertOk();
        Livewire::test(Diary::class, ['date' => '2026-12-15'])->set('query', 'mau thu')->call('add', $this->food->id)->assertSee('Lưu 1 món')->call('remove', 0)->assertSet('items', []);
        $this->post('/meals', $this->payload)->assertRedirect();
        $this->get('/diary?date=2026-12-15')->assertOk()->assertSee('165 kcal');
        $this->actingAs(User::factory()->create())->postJson('/api/v1/meals', $this->payload)->assertForbidden();
    }
}
