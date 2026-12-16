<x-shell title="Thói quen">
<div class="flex flex-wrap justify-between gap-3 items-center mb-5">
<h1>Thói quen</h1>
<form method="get" class="flex flex-wrap gap-2 items-end">
<label>Ngày ghi<input type="date" name="date" max="{{ $today }}" required value="{{ $date }}"></label><button class="chip">Xem</button>
</form>
</div>
<x-habit-summary :summary="$summary" :date="$date"/>
<div class="habit-grid"><section class="tile mb-5">
<h2 class="marker">Uống nước</h2>
<form method="post" action="/tracking/water" class="my-4 space-y-4">
@csrf
<input type="hidden" name="logged_on" value="{{ $date }}">
<input type="hidden" name="request_uuid" value="{{ \Illuminate\Support\Str::uuid() }}">
<div class="grid grid-cols-2 gap-3">
<label>Giờ uống<input type="time" name="drank_at" value="{{ old('drank_at',$time) }}" required></label>
<label>Lượng (ml)<input name="volume_ml" type="number" inputmode="numeric" min="1" max="100000" required value="{{ old('volume_ml') }}"></label>
</div>
<button class="primary">Thêm lần uống</button>
</form>
@forelse($entries as $entry)
@php($local=$entry->drank_at->timezone($entry->timezone)->format('H:i'))
<details class="border-t border-zinc-800">
<summary class="cursor-pointer py-3">{{ $local }} · {{ $entry->volume_ml }} ml · Sửa</summary>
<form method="post" action="/tracking/water/{{ $entry->id }}" class="space-y-3">
@csrf @method('PATCH')
<div class="fields">
<label>Ngày uống<input type="date" name="logged_on" value="{{ $date }}" max="{{ $today }}" required></label>
<label>Giờ uống · {{ $entry->timezone }}<input type="time" name="drank_at" value="{{ $local }}" required></label>
<label>Lượng (ml)<input type="number" name="volume_ml" value="{{ $entry->volume_ml }}" min="1" max="100000" required></label>
</div>
<button class="chip">Cập nhật</button>
</form>
<form method="post" action="/tracking/water/{{ $entry->id }}" data-confirm="Xóa lần uống này?" data-accept="Xóa">@csrf @method('DELETE')<button class="text-red-300">Xóa lần uống</button></form>
</details>
@empty<p class="muted">Chưa ghi lần uống nào.</p>@endforelse
</section>
<section class="tile mb-5">
<h2 class="marker">Giấc ngủ và vận động</h2>
<p class="muted">Nhập tổng thời gian trong ngày. Để trống nếu chưa biết, nhập 0 nếu không có.</p>
<form class="space-y-4 mt-3" method="post" action="/tracking/habits{{ $record?'/'.$record->id:'' }}">
@csrf @if($record) @method('PATCH') @endif
<input type="hidden" name="logged_on" value="{{ $date }}">
<div class="fields">
<x-field label="Ngủ (phút)" type="number" name="sleep_minutes" min="0" max="1440" :value="$record?->sleep_minutes"/>
<x-field label="Vận động (phút)" type="number" name="active_minutes" min="0" max="1440" :value="$record?->active_minutes"/>
</div>
<button class="primary">Lưu thời gian</button>
</form>
@if($record)<form action="/tracking/habits/{{ $record->id }}" method="post" data-confirm="Xóa thời gian ngủ và vận động ngày {{ date('d/m/Y',strtotime($date)) }}?" data-accept="Xóa">@csrf @method('DELETE')<button class="text-red-300">Xóa bản ghi thời gian</button></form>@endif
</section>
</div><x-training-day :training="$training" :date="$date" :today="$today"/>
</x-shell>
