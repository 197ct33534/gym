@props(['progress','date'])
<section class="tile body-stats">
<div class="section-line"><h2><x-icon name="progress"/>Cơ thể</h2><a href="/progress?date={{ $date }}#record"><x-icon name="plus" :size="16"/>Ghi số đo</a></div>
<div class="body-pair">
@foreach(['kg'=>['Cân gần nhất','kg','weight_date'],'waist_cm'=>['Vòng bụng','cm','waist_date']] as $field=>[$label,$unit,$stamp])
<div><p class="muted">{{ $label }}</p>
@if($progress[$field]!==null)
<strong>{{ $units->value($progress[$field],$unit) }} {{ $units->unit($unit) }}</strong>
<small>{{ date('d/m/Y',strtotime($progress[$stamp])) }}</small>
@else<strong>— <small>{{ $units->unit($unit) }}</small></strong><small>Chưa đo</small>@endif</div>
@endforeach
</div>
@if($progress['lost_kg']!==null)
<p class="muted">{{ $progress['lost_kg']<0?'Tăng':($progress['lost_kg']>0?'Giảm':'Không đổi') }} {{ $units->value(abs($progress['lost_kg']),'kg') }} {{ $units->unit('kg') }} so với ban đầu
@if($progress['percent']!==null) · {{ $progress['percent'] }}%@endif</p>
@endif
@if($progress['percent']!==null)<progress aria-label="Tiến độ giảm cân" value="{{ max(0,min(100,$progress['percent'])) }}" max="100"></progress>@endif
<a class="weight-goal" href="/progress?date={{ $date }}"><span>Ban đầu <b>{{ $units->value($progress['initial_kg'],'kg') }} {{ $units->unit('kg') }}</b></span><x-icon name="arrow" :size="16"/><span>Mục tiêu <b>{{ $units->value($progress['target_kg'],'kg') }} {{ $units->unit('kg') }}</b></span></a>
</section>
