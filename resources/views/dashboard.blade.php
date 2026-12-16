<x-shell title="Tổng quan">
<x-day title="Tổng quan" :date="$date"/>
<div class="board">
<x-training-day :training="$training" :date="$date" :today="$today"/>
<section class="tile nutrition">
<div class="section-line"><h2><x-icon name="flame"/>Dinh dưỡng</h2><a href="/diary?date={{ $date }}" aria-label="Mở nhật ký ăn uống"><x-icon name="open"/></a></div>
@php($energy=$targets['kcal'])
<div class="energy">
<div class="dial">
<svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="54"/><circle cx="60" cy="60" r="54" pathLength="100" stroke-dasharray="{{ $energy?min(100,100*$totals['kcal']/$energy):0 }} 100"/></svg>
<div><b>{{ \App\Support\NutritionDisplay::number($totals['kcal']) }}</b><small>KCAL</small></div>
</div>
<div>
<p class="muted">Mục tiêu ngày</p>
<strong>{{ $energy?number_format($energy,0,',','.').' kcal':'Chưa đặt mục tiêu' }}</strong>
@if($energy)<p class="delta">{{ $remaining['kcal']<0?'Vượt mốc':($remaining['kcal']==0?'Đạt mốc':'Còn lại') }} {{ $remaining['kcal']!=0?\App\Support\NutritionDisplay::number(abs($remaining['kcal'])).' kcal':'' }}</p>
<small>Khoảng {{ (float)$goal->kcal_min }}–{{ (float)$goal->kcal_max }} kcal</small>@endif
</div>
</div>
@foreach(['protein_g'=>'Protein','carbs_g'=>'Carb','fat_g'=>'Chất béo'] as $key=>$label)
@php($target=$targets[$key])
<div class="macro-line">
<div><span>{{ $label }}</span><b>{{ \App\Support\NutritionDisplay::number($totals[$key]) }} <small>{{ $target!==null?'/ '.$target:'' }} g</small></b></div>
@if($target)<progress aria-label="{{ $label }}" value="{{ min($target,$totals[$key]) }}" max="{{ $target }}"></progress>
@else<div class="no-target" title="Chưa đặt mục tiêu"></div>@endif
</div>
@endforeach
@if($goal)<small class="protein-note">Đạm {{ (float)$goal->protein_min }}–{{ (float)$goal->protein_max }} g · {{ $remaining['protein_g']<0?'vượt':'còn' }} {{ \App\Support\NutritionDisplay::number(abs($remaining['protein_g'])) }} g</small>@else<a href="/goals?date={{ $date }}">Chưa đặt mục tiêu · Mở mục tiêu →</a>@endif
@if($estimated)<p class="muted">Tổng có món ước tính.</p>@endif
</section>
<section class="tile consistency">
<div class="section-line"><h2><x-icon name="meal-plans"/>Nhịp tập 90 ngày</h2><a href="/workouts">Lịch sử <x-icon name="open" :size="16"/></a></div>
<p class="muted"><b>{{ $matrix['count'] }}</b> ngày đã tập <span>{{ $matrix['start'] }} — {{ $matrix['end'] }}</span></p>
@php($legend=['done'=>'Đã tập','rest'=>'Nghỉ','planned'=>'Chưa tập','empty'=>'Chưa có lịch','future'=>'Sắp tới'])
<div class="matrix" aria-label="Lịch tập 90 ngày">
@foreach($matrix['cells'] as $key=>$state)
<span class="{{ $state }} {{ $key===$today?'now':'' }}" title="{{ date('d/m/Y',strtotime($key)).' · '.$legend[$state] }}"></span>
@endforeach
</div>
<div class="legend">@foreach($legend as $state=>$text)@continue($state==='future' && $date<=$today)<span><i class="{{ $state }}"></i>{{ $text }}</span>@endforeach<span><i class="now"></i>Hôm nay</span></div>
</section>
<x-progress-card :progress="$progress" :date="min($date,$today)"/>
<section class="tile meal-list">
<div class="section-line"><h2><x-icon name="diary"/>Ba bữa chính</h2><a href="/diary?date={{ $date }}">Nhật ký <x-icon name="open" :size="16"/></a></div>
@if(!$hasEntries)<p class="muted">Chưa ghi món nào trong ngày.</p>@endif
@foreach($slots as $slot=>$meal)
<div class="meal-row">
<span class="eyebrow">0{{ $loop->iteration }}</span>
<div><strong>{{ $meal['name'] }}</strong>
@if(count($meal['items']))<p class="muted">{{ $meal['items']->implode(' · ') }}</p><x-macros :data="$meal['totals']"/>@endif</div>
<a href="/diary?date={{ $date }}&slot={{ $slot }}#add"><x-icon name="plus" :size="15"/>Ghi món</a>
</div>
@endforeach
</section>
<x-habit-summary :summary="$habits" :date="min($date,$today)"/>
</div>
</x-shell>
