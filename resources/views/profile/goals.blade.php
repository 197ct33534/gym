<x-shell title="Mục tiêu">
<h1>Mục tiêu mỗi ngày</h1>
<form method="get" action="/goals" class="my-6 flex flex-wrap items-end gap-3">
<x-field label="Xem ngày" name="date" type="date" :value="$date" required/>
<button class="text-lime-300">Tra cứu</button>
</form>
@if($current)
<p class="mb-5">Áp dụng từ {{ date('d/m/Y',strtotime($current->effective_on)) }} · Bản {{ $current->revision }} · {{ (float)$current->kcal_target }} kcal · {{ (float)$current->protein_target }} g protein</p>
@else
<p class="mb-5 text-zinc-300">Chưa có mục tiêu cho ngày này. Các số bên dưới là gợi ý để bạn điều chỉnh trước khi lưu.</p>
@endif
<form method="post" action="/goals" class="panel space-y-6">
@csrf
<x-field type="date" label="Ngày bắt đầu áp dụng" name="effective_on" :min="$today" :value="max($today,$date)" required/>
@foreach(['kcal'=>'Năng lượng (kcal)','protein'=>'Protein (g)'] as $metric=>$title)
<fieldset><legend class="font-semibold mb-3">{{ $title }}</legend>
<div class="grid grid-cols-3 gap-2">
@foreach(['min'=>'Thấp nhất','target'=>'Mục tiêu','max'=>'Cao nhất'] as $bound=>$label)
<x-field :name="$metric.'_'.$bound" :label="$label" type="text" inputmode="decimal" pattern="[0-9]+([.,][0-9]{1,3})?" :value="(float)$values[$metric.'_'.$bound]" required/>
@endforeach
</div></fieldset>
@endforeach
<h2>Chỉ tiêu tùy chọn</h2>
<div class="fields">
@foreach(['carbs_target'=>'Carb (g)','fat_target'=>'Chất béo (g)','water_ml'=>'Nước (ml)','sleep_minutes'=>'Ngủ (phút)','active_minutes'=>'Vận động (phút)'] as $key=>$label)
<x-field :name="$key" :label="$label" type="number" :step="str_ends_with($key,'target')?'0.001':'1'" :value="isset($values[$key])?(float)$values[$key]:null" placeholder="Chưa đặt"/>
@endforeach
</div>
<p class="text-sm text-zinc-400">Mỗi lần lưu tạo một phiên bản mới. Phiên bản cuối cùng của ngày được ưu tiên. Để trống chỉ tiêu tùy chọn để bỏ mục tiêu đó.</p>
<button class="primary">Lưu mục tiêu</button>
</form>
<section class="mt-8 space-y-4">
<h2>Lịch sử và kế hoạch</h2>
@forelse($history as $entry)
<details class="panel">
<summary class="cursor-pointer break-words">{{ date('d/m/Y',strtotime($entry->effective_on)) }} · Bản {{ $entry->revision }} {{ $entry->effective_on>$today?'· Sắp tới':'' }} · {{ (float)$entry->kcal_target }} kcal · {{ (float)$entry->protein_target }} g protein</summary>
<p class="my-3 text-zinc-400">Lưu lúc {{ $entry->created_at->timezone($entry->timezone)->format('d/m/Y H:i') }} · {{ $entry->timezone }}</p>
<p>{{ (float)$entry->kcal_min }}–{{ (float)$entry->kcal_max }} kcal · {{ (float)$entry->protein_min }}–{{ (float)$entry->protein_max }} g protein</p>
@foreach(['carbs_target'=>'Carb (g)','fat_target'=>'Chất béo (g)','water_ml'=>'Nước (ml)','sleep_minutes'=>'Ngủ (phút)','active_minutes'=>'Vận động (phút)'] as $key=>$label)
<p>{{ $label }} · {{ isset($entry->$key)?(float)$entry->$key:'Chưa đặt' }}</p>
@endforeach
</details>
@empty<p>Chưa có phiên bản nào.</p>@endforelse
<div id="pages"><x-pager :pages="$history"/></div>
</section>
</x-shell>
