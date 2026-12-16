<x-shell title="Báo cáo">
<div class="flex flex-wrap gap-3 items-center justify-between">
<h1>Báo cáo</h1>
<nav class="flex flex-wrap gap-2" aria-label="Loại báo cáo">
@foreach(['week'=>'Tuần','month'=>'Tháng'] as $key=>$label)
<a class="chip {{ $period===$key?'bg-lime-300 text-zinc-950':'text-zinc-200' }}" href="/reports?date={{ $date }}&period={{ $key }}&metric={{ $metric }}">{{ $label }}</a>
@endforeach
</nav>
</div>
<form class="flex items-end flex-wrap gap-3 my-4" method="get">
<input type="hidden" name="period" value="{{ $period }}">
<label>Chọn ngày trong kỳ<input type="date" name="date" required value="{{ $date }}" max="{{ $today }}"></label>
<label>Chỉ số biểu đồ<select name="metric">
@foreach($labels as $field=>[$name,$unit])
<option value="{{ $field }}" @selected($field===$metric)>{{ $name }} ({{ $unit }})</option>
@endforeach
</select></label>
<button class="chip">Xem</button>
</form>
<div class="flex gap-3 flex-wrap justify-between">
<a href="/reports?metric={{ $metric }}&period={{ $period }}&date={{ $previous['from'] }}">← Kỳ trước</a>
<a href="/reports?metric={{ $metric }}&period={{ $period }}">Hiện tại</a>
@if($next)<a href="/reports?metric={{ $metric }}&period={{ $period }}&date={{ $next }}">Kỳ sau →</a>@endif
</div>
<section class="tile my-4 space-y-2">
<h2>{{ date('d/m/Y',strtotime($current['from'])) }} → {{ date('d/m/Y',strtotime($current['to'])) }}</h2>
<p class="muted">Đối chiếu {{ date('d/m/Y',strtotime($previous['from'])) }} → {{ date('d/m/Y',strtotime($previous['to'])) }}</p>
@if($partial)<p class="muted">Kỳ đang diễn ra. So với các ngày đầu kỳ trước, tối đa bằng số ngày đã qua.</p>@endif
<p class="muted">Trung bình chỉ tính những ngày đã ghi từng chỉ số. Dấu — nghĩa là chưa đủ dữ liệu. Tỷ lệ đạt chỉ xét ngày có cả mục tiêu và số liệu.</p>
@if($current['estimated'] || $previous['estimated'])<p class="text-amber-300">Có bữa ăn chứa giá trị ước tính.</p>@endif
</section>
<section class="tile mb-4">
<h2>{{ $labels[$metric][0] }} theo ngày · {{ $units->unit($labels[$metric][1]) }}</h2>
@if($current['metrics'][$metric]['days']===0)
<p class="muted mt-3">Kỳ này chưa có dữ liệu cho chỉ số đã chọn.</p>
@elseif($current['length']===1)
<p class="text-lime-300 text-xl">{{ $units->value($points->first()['y'],$labels[$metric][1]) }} {{ $units->unit($labels[$metric][1]) }}</p>
@else
<div data-trend="{{ json_encode($units->points($points->all(),$labels[$metric][1])) }}" data-unit="{{ $units->unit($labels[$metric][1]) }}" data-label="{{ $labels[$metric][0] }}" class="min-h-56" aria-label="Biểu đồ {{ $labels[$metric][0] }}"></div>
@endif
</section>
<section class="tile mb-4">
<h2>Tập luyện</h2>
<p class="text-lime-300 text-xl mt-2">{{ $current['sessions'] }} buổi hoàn tất · {{ $current['training_days'] }} ngày tập</p>
<p class="muted">Kỳ trước · {{ $previous['sessions'] }} buổi trong {{ $previous['training_days'] }} ngày</p>
</section>
@foreach(['Dinh dưỡng'=>['kcal','protein_g','carbs_g','fat_g'],'Thói quen'=>['water_ml','sleep_minutes','active_minutes'],'Số đo'=>['kg','waist_cm']] as $title=>$keys)
<h2 class="marker mt-6 mb-3">{{ $title }}</h2>
<div class="grid sm:grid-cols-2 gap-3">
@foreach($keys as $key)
@php
[$name,$unit]=$labels[$key];
$m=$current['metrics'][$key];
$p=$previous['metrics'][$key];
$body=in_array($key,['kg','waist_cm']);
$field=$body?'change':'average';
$delta=$differences[$key];
if($body){
foreach(['first','last','change'] as $property){
$m[$property]=$units->value($m[$property],$unit);
$p[$property]=$units->value($p[$property],$unit);
}
$delta=$units->value($delta,$unit);
$unit=$units->unit($unit);
}
@endphp
<article class="tile space-y-2">
<div class="flex flex-wrap justify-between gap-2"><strong>{{ $name }}</strong><span class="muted">{{ $m['days'] }}/{{ $current['length'] }} ngày ghi</span></div>
<p class="text-2xl font-semibold text-lime-300">{{ $m[$field]===null?'—':($body&&$m[$field]>0?'+':'').$m[$field].' '.$unit }} <span class="muted">{{ $body?'thay đổi':'/ ngày ghi' }}</span></p>
@if($body && $m['days'])<p>{{ $m['first'] }} → {{ $m['last'] }} {{ $unit }}</p>
@elseif($m['total']!==null)<p>Tổng {{ $m['total'] }} {{ $unit }}</p>@endif
@if($m['evaluated'])<p>Đạt mục tiêu {{ $m['met'] }}/{{ $m['evaluated'] }} ngày</p>@endif
<p class="muted">Kỳ trước · {{ $p[$field]===null?'—':$p[$field].' '.$unit }} · {{ $p['days'] }}/{{ $previous['length'] }} ngày ghi</p>
@if($delta!==null)<p class="muted">{{ $body?'Chênh lệch mức thay đổi':'Chênh lệch trung bình' }} · {{ $delta>0?'+':'' }}{{ $delta }} {{ $unit }}</p>@endif
</article>
@endforeach
</div>
@endforeach
<h2 class="mt-7 mb-3">Đối chiếu từng ngày</h2>
@foreach($current['days']->reverse() as $day)
<details class="tile mb-2">
<summary class="min-h-11 cursor-pointer py-2">{{ date('d/m/Y',strtotime($day['date'])) }} · {{ $day['values']['kcal']===null?'Chưa ghi bữa':$day['values']['kcal'].' kcal' }} · {{ $day['workouts'] }} buổi</summary>
<dl>
@foreach($labels as $key=>[$name,$unit])
<div class="flex flex-wrap justify-between gap-2 py-2 border-t border-zinc-800">
<dt>{{ $name }}</dt>
<dd>{{ $day['values'][$key]===null?'—':$units->value($day['values'][$key],$unit).' '.$units->unit($unit) }}
@if(isset($day['targets'][$key]))<span class="muted"> / {{ implode('–',$day['targets'][$key]) }} {{ $unit }}</span>@endif
@if(isset($day['met'][$key]))<span>{{ $day['met'][$key]?'· Đạt':'· Ngoài mục tiêu' }}</span>@endif</dd>
</div>
@endforeach
</dl>
<div class="flex flex-wrap gap-4">
<a href="/dashboard?date={{ $day['date'] }}">Tổng quan</a><a href="/diary?date={{ $day['date'] }}">Nhật ký</a><a href="/habits?date={{ $day['date'] }}">Thói quen</a>
</div>
</details>
@endforeach
</x-shell>
