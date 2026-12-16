@props(['ranges'])
<div class="grid grid-cols-2 sm:grid-cols-4 gap-2 my-3">
@foreach(['kcal'=>'kcal','protein_g'=>'Đạm (g)','carbs_g'=>'Carb (g)','fat_g'=>'Béo (g)'] as $key=>$label)
<div class="rounded-xl bg-zinc-900 p-3 break-words"><div class="muted">{{ $label }}</div>
@isset($ranges[$key]['amount'])<strong class="text-lime-300 text-xl">{{ (float)$ranges[$key]['amount'] }}</strong>@endisset
<div>{{ (float)$ranges[$key]['min'] }} – {{ (float)$ranges[$key]['max'] }}</div></div>
@endforeach
</div>
