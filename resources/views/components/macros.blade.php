@props(['data'])
<p class="nutrient-strip">
@foreach(['kcal'=>'kcal','protein_g'=>'g đạm','carbs_g'=>'g carb','fat_g'=>'g béo'] as $key=>$unit)<span><b>{{ round($data[$key],2) }} {{ $unit }}</b></span>@endforeach
</p>
