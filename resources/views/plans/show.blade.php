<x-shell :title="$plan->title">
<a href="/meal-plans">← Các tuần</a>
<h1 class="break-words">{{ $plan->title }}</h1>
<p class="my-3 muted">{{ date('d/m/Y',strtotime($plan->week_start)) }} – {{ date('d/m/Y',strtotime($plan->dateFor(6))) }} · Đã lập {{ $filled }}/21 bữa</p>
<div class="tile mb-4">
<div class="flex items-center justify-between gap-3 flex-wrap"><h2>Tổng dự kiến cả tuần</h2><a class="chip" href="/meal-plans/{{ $plan->id }}/shopping">Danh sách đi chợ →</a></div>
<x-macros :data="$totals"/>
<p class="muted">Chưa tính vào nhật ký cho đến khi bạn xác nhận đã ăn.</p>
</div>
<nav class="flex gap-2 flex-wrap mb-5" aria-label="Chọn ngày">
@foreach($days as $offset=>$day)<a class="chip" href="#day-{{ $offset }}">{{ $offset===6?'CN':'T'.($offset+2) }}</a>@endforeach
</nav>
@foreach($days as $offset=>$day)
<section id="day-{{ $offset }}" class="mb-8 scroll-mt-3">
<div class="flex items-center flex-wrap justify-between gap-2">
<h2>{{ config('workouts.days')[$offset+1] }} · {{ date('d/m/Y',strtotime($day['date'])) }} {{ $day['date']===$today?'· Hôm nay':'' }}</h2>
<x-macros :data="$day['totals']"/>
</div>
<div class="grid gap-3 md:grid-cols-3">
@foreach($day['meals'] as $slot=>$meal)
<article class="tile" data-slot="{{ $slot }}">
<h3 class="font-bold">{{ $meal['label'] }}</h3>
@forelse($meal['items']->groupBy('recipe') as $recipe=>$rows)
<p class="mt-3 font-semibold">{{ $recipe }}</p>
@foreach($rows as $line)
<a class="text-sm" href="/meal-plans/{{ $plan->id }}/edit-item/{{ $line->id }}">{{ $line->conversion['name'] }} · {{ (float)$line->amount }} {{ $line->unit==='serving'?'suất':$line->unit }} · Sửa</a>
<p class="muted">{{ $line->conversion['preparation'] }} · {{ (float)$line->kcal }} kcal {{ $line->diary_entries_exists?'· Đã ghi':'' }}</p>
@endforeach
@empty<p class="muted mt-2">Chưa có món</p>@endforelse
@if($meal['items']->isNotEmpty())<x-macros :data="$meal['totals']"/>@endif
<a class="text-sm" href="/meal-plans/{{ $plan->id }}/edit-item?day={{ $offset }}&slot={{ $slot }}">+ Nguyên liệu</a>
@if($meal['items']->isNotEmpty() && $day['date']<=$today)
@if($meal['items']->contains(fn($row)=>!$row->diary_entries_exists))
<a class="chip w-full justify-center" href="/meal-plans/{{ $plan->id }}/review?day_offset={{ $offset }}&slot={{ $slot }}">Xác nhận đã ăn</a>
@else
<a href="/diary?date={{ $day['date'] }}#{{ $slot }}">Xem nhật ký →</a>
@endif
@endif
</article>
@endforeach
</div>
</section>
@endforeach
<details><summary class="cursor-pointer py-3">Quản lý thực đơn</summary>
<form method="post" action="/meal-plans/{{ $plan->id }}">@csrf @method('PATCH')<x-field label="Tên thực đơn" name="title" :value="$plan->title" maxlength="100" required/><button class="chip mt-3">Đổi tên</button></form>
<form method="post" action="/meal-plans/{{ $plan->id }}" data-confirm="Ẩn thực đơn tuần này? Nhật ký sẽ được giữ nguyên." data-accept="Ẩn thực đơn">@csrf @method('DELETE')<button class="text-red-300">Xóa thực đơn</button></form>
</details>
</x-shell>
