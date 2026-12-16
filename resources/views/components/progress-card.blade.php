@props(['progress','date'])
<section class="tile mb-5">
<div class="flex items-center justify-between flex-wrap gap-2">
<h2>Tiến độ cơ thể</h2>
<a href="/progress?date={{ $date }}#record">+ Ghi số đo</a>
</div>
<div class="grid grid-cols-2 gap-4 sm:grid-cols-4 mt-3">
@foreach(['kg'=>['Cân gần nhất','kg','weight_date'],'waist_cm'=>['Vòng bụng','cm','waist_date'],'initial_kg'=>['Ban đầu','kg',null],'target_kg'=>['Mục tiêu','kg',null]] as $field=>[$label,$unit,$stamp])
<div><p class="muted">{{ $label }}</p>
@if($progress[$field]!==null)
<strong class="text-xl">{{ $units->value($progress[$field],$unit) }} {{ $units->unit($unit) }}</strong>
@if($stamp)<p class="muted">{{ date('d/m/Y',strtotime($progress[$stamp])) }}</p>@endif
@else<p>Chưa đo</p>@endif
</div>
@endforeach
</div>
@if($progress['lost_kg']!==null)
<div class="flex justify-between flex-wrap gap-2 mt-4">
<span>{{ $progress['lost_kg']<0?'Tăng':($progress['lost_kg']>0?'Giảm':'Không đổi') }} {{ $units->value(abs($progress['lost_kg']),'kg') }} {{ $units->unit('kg') }} so với ban đầu</span>
@if($progress['percent']!==null)<strong class="text-lime-300">{{ $progress['percent'] }}%</strong>@endif
</div>
@if($progress['percent']!==null)
<progress aria-label="Tiến độ giảm cân" class="accent-lime-300 w-full h-2" value="{{ max(0,min(100,$progress['percent'])) }}" max="100"></progress>
@endif
@endif
<a href="/progress?date={{ $date }}">Xem biểu đồ và lịch sử →</a>
</section>
