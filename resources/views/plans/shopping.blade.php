<x-shell title="Danh sách đi chợ">
<a href="/meal-plans/{{ $menu->id }}">← Thực đơn</a>
<h1>Danh sách đi chợ</h1>
<p class="mt-3 break-words">{{ $menu->title }} · {{ date('d/m/Y',strtotime($menu->week_start)) }} – {{ date('d/m/Y',strtotime($menu->dateFor(6))) }}</p>
<p class="muted my-3">Lượng theo trạng thái đã chọn trong thực đơn. Khối lượng đã nấu không tự quy thành nguyên liệu sống.</p>
<p class="text-lime-300 my-4">Đã mua {{ count(array_filter(array_column($rows,'checked'))) }}/{{ count($rows) }} loại</p>
<div class="space-y-3">
@forelse($rows as $row)
<form id="item-{{ $row['key'] }}" method="post" action="/meal-plans/{{ $menu->id }}/shopping" class="tile flex gap-3 justify-between flex-wrap items-center scroll-mt-20">
@csrf @method('PUT')
<input type="hidden" name="key" value="{{ $row['key'] }}">
<input type="hidden" name="checked" value="{{ $row['checked']?0:1 }}">
<div class="min-w-0"><strong class="{{ $row['checked']?'line-through text-zinc-400':'' }}">{{ $row['name'] }}</strong>
<p class="muted">{{ $row['preparation'] }}</p>
<p class="text-lime-300 font-semibold">{{ $row['amount'] }} {{ $row['unit'] }}</p></div>
<button class="chip" aria-pressed="{{ $row['checked']?'true':'false' }}">{{ $row['checked']?'✓ Đã mua · Bỏ dấu':'Đánh dấu đã mua' }}</button>
</form>
@empty<p>Hãy thêm nguyên liệu vào thực đơn để lập danh sách.</p>@endforelse
</div>
</x-shell>
