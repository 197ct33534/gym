<x-shell title="Tổng quan">
<x-day title="Tổng quan" :date="$date"/>
<x-progress-card :progress="$progress" :date="min($date,$today)"/>
<x-training-day :training="$training" :date="$date" :today="$today"/>
<x-habit-summary :summary="$habits" :date="min($date,$today)"/>
@if(!$hasEntries)<p class="notice">Chưa ghi món nào trong ngày. <a href="/diary?date={{ $date }}#add">Ghi bữa đầu tiên →</a></p>@endif
@if(!$goal)<a class="mb-3" href="/goals?date={{ $date }}">Chưa đặt mục tiêu cho ngày này · Mở mục tiêu →</a>@endif
<section class="grid gap-3 sm:grid-cols-3">
@foreach(['kcal'=>'Năng lượng','protein_g'=>'Protein','carbs_g'=>'Carb','fat_g'=>'Chất béo'] as $key=>$label)
@php
$isEnergy=$key==='kcal';
$unit=$isEnergy?'kcal':'g';
$target=$targets[$key];
$delta=$remaining[$key];
@endphp
<article class="tile {{ $isEnergy?'sm:col-span-3 bg-linear-to-br from-zinc-900 to-lime-950':'' }}">
<div class="flex justify-between gap-2 items-center flex-wrap"><h2>{{ $label }}</h2>
@if($within[$key]??false)<span class="text-xs text-lime-300">Trong khoảng mục tiêu</span>@endif</div>
<div class="mt-4 flex items-baseline flex-wrap gap-2">
<strong class="{{ $isEnergy?'text-5xl':'text-3xl' }} tracking-tight">{{ $totals[$key] }}</strong>
<span class="muted">{{ $target!==null?'/ '.$target:'' }} {{ $unit }}</span>
</div>
@if($target!==null)
<progress class="w-full h-2 my-3 accent-lime-300" aria-label="{{ $label }}" value="{{ min($target,$totals[$key]) }}" max="{{ $target }}"></progress>
<p class="{{ $delta<0?'text-amber-300':'text-lime-300' }}">{{ $delta<0?'Vượt mốc':($delta==0?'Đạt mốc':'Còn lại') }} {{ $delta!=0?abs($delta).' '.$unit:'' }}</p>
@if($isEnergy || $key==='protein_g')<p class="muted">Khoảng {{ (float)($isEnergy?$goal->kcal_min:$goal->protein_min) }}–{{ (float)($isEnergy?$goal->kcal_max:$goal->protein_max) }} {{ $unit }}</p>@endif
@else<p class="muted">Chưa đặt mục tiêu</p>@endif
</article>
@endforeach
</section>
@if($estimated)<p class="text-amber-300">Tổng có món ước tính.</p>@endif
<div class="flex items-center justify-between gap-2 mt-8 mb-3"><h2>Ba bữa chính</h2><a href="/diary?date={{ $date }}">Xem nhật ký →</a></div>
<div class="grid gap-3 sm:grid-cols-3">
@foreach($slots as $slot=>$meal)
<article class="tile flex flex-col justify-between">
<div><h2>{{ $meal['name'] }}</h2>
@if(count($meal['items']))<p class="muted">{{ $meal['items']->implode(' · ') }}</p><x-macros :data="$meal['totals']"/>
@else<p class="muted">Chưa ghi món</p>@endif</div>
<a href="/diary?date={{ $date }}&slot={{ $slot }}#add">+ Ghi món</a>
</article>
@endforeach
</div>
</x-shell>
