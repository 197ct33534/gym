<x-shell title="Nhật ký ăn uống">
<x-day title="Nhật ký ăn uống" :date="$date"/>
@if(app(\App\Services\FitnessAI::class)->available())
<a class="chip mb-4" href="/recognitions"><x-icon name="camera"/>Nhận diện ảnh bằng AI</a>
@else
<p class="muted mb-4">Nhận diện ảnh hiện chưa khả dụng. <a href="#add">Ghi món thủ công</a> · <a href="/recognitions">Xem bản nháp</a></p>
@endif
<div class="diary-columns"><div class="space-y-4">
<div class="tile"><a href="/dashboard?date={{ $date }}">Tổng dinh dưỡng →</a>
@if($summary['hasEntries'])<x-macros :data="$summary['totals']"/>@else<p class="muted">Chưa ghi món trong ngày.</p>@endif</div>
@foreach(\App\Models\MealLog::SLOTS as $slot=>$name)
@php($meal=$meals->get($slot))
<section id="{{ $slot }}" class="tile">
<div class="flex justify-between items-center"><h2>{{ $name }}</h2><a href="/diary?date={{ $date }}&slot={{ $slot }}#add">+ Ghi món</a></div>
@if($meal?->items->isNotEmpty())<x-macros :data="$summary['slots'][$slot]['totals']"/>@endif
@forelse($meal?->items??[] as $item)
<details class="border-t border-zinc-800 py-3">
<summary class="cursor-pointer">{{ $item->name }} · {{ (float)$item->amount }} {{ $item->unit==='serving'?'suất':$item->unit }}
@if($item->origin==='ai_estimate')<span class="text-amber-300">AI ước tính · đã duyệt</span>@endif
<x-macros :data="$item"/></summary>
@if($item->ranges)<x-ranges :ranges="$item->ranges"/>@endif
<p class="muted">{{ $item->conversion['preparation'] }} · {{ $item->conversion['source'] }} · {{ (float)$item->base_qty }} {{ $item->conversion['base_unit'] }}</p>
<form method="post" data-portion data-base="{{ $item->conversion['base_unit'] }}" data-serving="{{ $item->conversion['serving_size'] }}" data-density="{{ $item->conversion['density_g_ml']??null }}" class="flex flex-wrap gap-2 items-end" action="/items/{{ $item->id }}">
@csrf @method('PATCH')
<label class="w-28">Lượng<input name="amount" type="number" min="0.000001" step="0.000001" required value="{{ (float)$item->amount }}"></label>
<label>Đơn vị<select name="unit"><x-units :conversion="$item->conversion" :current="$item->unit"/></select></label>
<button class="chip">Cập nhật</button>
<output class="muted w-full" aria-live="polite"></output>
</form>
<form method="post" action="/items/{{ $item->id }}" data-confirm="Xóa dòng nhật ký này?" data-accept="Xóa">@csrf @method('DELETE')<button class="text-red-300">Xóa món</button></form>
</details>
@empty<p class="muted">Chưa ghi món.</p>@endforelse
@if($meal?->photo_url)
<a href="{{ $meal->photo_url }}" target="_blank"><img class="rounded-xl max-h-48" src="{{ $meal->photo_url }}" alt="Ảnh {{ $name }}"></a>
<form method="post" action="/meals/{{ $meal->id }}/photo" data-confirm="Xóa ảnh bữa ăn?" data-accept="Xóa">@csrf @method('DELETE')<button class="text-red-300">Xóa ảnh</button></form>
@endif
</section>
@endforeach
</div><livewire:diary :date="$date"/>
</div>
</x-shell>
