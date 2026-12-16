<?php

namespace App\Actions;

use App\Models\Food;
use App\Models\MealLog;
use App\Models\MealLogItem;
use App\Models\MealPlan;
use App\Models\User;
use App\Services\MealPhoto;
use App\Services\NutritionCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class LogMeal
{
    public function __construct(private NutritionCalculator $calculator, private MealPhoto $photos, private CopyMeal $copy) {}

    public function handle(User $user, array $data, ?MealPlan $plan = null): MealLog
    {
        $file = $data['photo'] ?? null;
        $payload = [$data['logged_on'], $data['slot'], $data['items'], $file ? hash_file('sha256', $file->getRealPath()) : null];
        if ($plan) {
            $payload[] = $plan->id;
        }
        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        $newPath = $oldPath = null;
        try {
            $meal = DB::transaction(function () use ($user, $data, $plan, $file, $hash, &$newPath, &$oldPath) {
                $profile = $user->profile()->lockForUpdate()->firstOrFail();
                $key = ['user_id' => $user->id, 'request_uuid' => $data['request_uuid']];
                $previous = DB::table('write_requests')->where($key)->first();
                if ($previous) {
                    abort_unless($previous->payload_hash === $hash && $previous->resource_type === 'meal', 409, 'Mã gửi đã được sử dụng.');

                    return $user->meals()->findOrFail($previous->resource_id);
                }
                $meal = $user->meals()->firstOrCreate(['logged_on' => $data['logged_on'], 'slot' => $data['slot']], ['timezone' => $profile->timezone]);
                if ($plan) {
                    $meal->items()->createMany($this->copy->snapshots($user, $plan, $data));
                } else {
                    $foods = Food::visible($user)->with('nutrition')->whereIn('id', array_column($data['items'], 'food_id'))->get()->keyBy('id');
                    foreach ($data['items'] as $row) {
                        $meal->items()->create($this->snapshot($foods->get($row['food_id']), $row));
                    }
                }
                if ($file) {
                    $oldPath = $meal->photo_path;
                    $newPath = $this->photos->store($file, $user->id);
                    $meal->photo_path = $newPath;
                    $meal->save();
                }
                DB::table('write_requests')->insert($key + ['resource_type' => 'meal', 'resource_id' => $meal->id, 'payload_hash' => $hash, 'created_at' => now(), 'updated_at' => now()]);

                return $meal;
            });
        } catch (Throwable $e) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw $e;
        }
        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return $meal;
    }

    private function snapshot(?Food $food, array $row): array
    {
        if (! $food) {
            throw ValidationException::withMessages(['items' => 'Món không còn khả dụng.']);
        }
        $conversion = $food->only(['base_unit', 'serving_size', 'serving_label', 'density_g_ml', 'source', 'preparation']);

        return [
            'food_nutrition_id' => $food->nutrition->id,
            'name' => $food->name, 'conversion' => $conversion,
            'origin' => $food->user_id ? 'manual' : 'catalog', 'confirmed_at' => now(),
        ] + $this->calculator->calculate($food->nutrition, $conversion, $row['amount'], $row['unit']);
    }

    public function change(User $user, MealLogItem $item, array $data): void
    {
        DB::transaction(function () use ($user, $item, $data) {
            $line = $user->meals()->findOrFail($item->meal_log_id)->items()->lockForUpdate()->findOrFail($item->id);
            $values = isset($data['food_id']) ? $this->snapshot(Food::visible($user)->with('nutrition')->find($data['food_id']), $data) :
                $this->calculator->calculate($line->nutrition, $line->conversion, $data['amount'], $data['unit']);
            if ($line->recognition_id) {
                $values['ranges'] = null;
                if (isset($data['food_id'])) {
                    $values['recognition_id'] = null;
                }
            }
            $line->update($values);
        });
    }
}
