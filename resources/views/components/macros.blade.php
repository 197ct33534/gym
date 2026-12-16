@props(['data'])
<p class="nutrient-strip">
@foreach(['kcal'=>'kcal','protein_g'=>'g đạm','carbs_g'=>'g carb','fat_g'=>'g béo'] as $key=>$unit)<span><b>{{ \App\Support\NutritionDisplay::number($data[$key]) }} {{ $unit }}</b></span>@endforeach
</p>
