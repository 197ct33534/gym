<x-shell title="Xác nhận bữa ăn">
<a href="/meal-plans/{{ $menu->id }}#day-{{ $day_offset }}">← Quay lại thực đơn</a>
<h1>{{ $label }} · {{ date('d/m/Y',strtotime($date)) }}</h1>
<p class="muted my-4">Chỉnh lại lượng đã ăn. Các dòng đã ghi trước đó không xuất hiện và không bị thay thế.</p>
@if($lines->isEmpty())<a href="/diary?date={{ $date }}#{{ $slot }}">Không còn dòng cần ghi · Mở nhật ký</a>
@else
<form class="space-y-4" method="post" action="/meal-plans/{{ $menu->id }}/copy-to-diary">
@csrf
<input type="hidden" name="day_offset" value="{{ $day_offset }}">
<input type="hidden" name="slot" value="{{ $slot }}">
<input type="hidden" name="request_uuid" value="{{ \Illuminate\Support\Str::uuid() }}">
@foreach($lines as $i=>$line)
<section class="tile">
<h2>{{ $line->recipe }} · {{ $line->conversion['name'] }}</h2>
<p class="muted">{{ $line->conversion['preparation'] }} · {{ $line->conversion['source'] }}</p>
<input type="hidden" name="items[{{ $i }}][item_id]" value="{{ $line->id }}">
<input type="hidden" name="items[{{ $i }}][version_id]" value="{{ $line->food_nutrition_id }}">
<div class="fields my-3">
<label>Lượng thực tế<input required name="items[{{ $i }}][amount]" type="number" min="0.000001" step="0.000001" value="{{ (float)$line->amount }}"></label>
<label>Đơn vị<select name="items[{{ $i }}][unit]"><x-units :conversion="$line->conversion" :current="$line->unit"/></select></label>
</div>
<label class="flex items-center gap-3 min-h-11"><input class="w-5 h-5 mt-0 accent-lime-300" type="checkbox" name="items[{{ $i }}][skip]" value="1">Bỏ qua nguyên liệu này</label>
</section>
@endforeach
<label class="flex items-center gap-3 min-h-11"><input class="w-5 h-5 mt-0 accent-lime-300 shrink-0" type="checkbox" required name="confirmed" value="1">Tôi đã ăn và xác nhận các định lượng trên.</label>
<button class="primary">Ghi vào nhật ký</button>
</form>
@endif
</x-shell>
