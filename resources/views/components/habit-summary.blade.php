@props(['summary','date'])
<section class="tile mb-5">
<div class="flex flex-wrap items-center justify-between gap-2"><h2>Thói quen trong ngày</h2>
@if(request()->is('habits'))<a href="/goals?date={{ $date }}">Mục tiêu →</a>@else<a href="/habits?date={{ $date }}">Ghi thói quen →</a>@endif</div>
<div class="grid sm:grid-cols-3 gap-4 mt-3">
@foreach(['water_ml'=>['Nước','ml'],'sleep_minutes'=>['Ngủ','phút'],'active_minutes'=>['Vận động','phút']] as $key=>[$label,$unit])
@php($metric=$summary[$key])
<div>
<p class="muted">{{ $label }}</p>
<strong class="text-lg">{{ $metric['value']===null?'Chưa ghi':$metric['value'].' '.$unit }}</strong>
@if($metric['target']!==null)
<span class="muted"> / {{ $metric['target'] }} {{ $unit }}</span>
@if($metric['value']!==null)
<progress class="w-full accent-lime-300 h-2" aria-label="{{ $label }}" max="{{ $metric['target'] }}" value="{{ min($metric['value'],$metric['target']) }}"></progress>
<p class="text-sm text-lime-300">{{ $metric['met']?'Đạt mục tiêu':'Còn '.($metric['target']-$metric['value']).' '.$unit }}</p>
@endif
@else<p class="muted">Chưa đặt mục tiêu</p>@endif
</div>
@endforeach
</div>
</section>
