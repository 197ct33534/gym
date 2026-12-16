<x-shell title="Thực đơn tuần">
<h1>Thực đơn tuần</h1>
<p class="muted my-3">7 ngày · 3 bữa mỗi ngày. Chỉ những món bạn xác nhận đã ăn mới vào nhật ký.</p>
@if($current)<a class="primary mb-4" href="/meal-plans/{{ $current->id }}">Mở tuần này →</a>@endif
<form method="post" action="/meal-plans" class="tile space-y-4">
@csrf
<h2 class="marker">Lập thực đơn</h2>
<div class="fields">
<x-field label="Tên thực đơn" name="title" required maxlength="100"/>
<x-field label="Thứ hai đầu tuần" type="date" name="week_start" step="7" min="1970-01-05" :value="$current?$current->dateFor(7):$monday" required/>
</div>
<button class="primary">Tạo thực đơn</button>
<p class="muted">Nếu đã xóa tuần này, tạo lại sẽ khôi phục các món cũ.</p>
</form>
<div class="grid gap-3 sm:grid-cols-2 my-5">
@foreach($plans as $plan)
<article class="tile"><a href="/meal-plans/{{ $plan->id }}">{{ $plan->title }} →</a>
<p class="muted">{{ date('d/m/Y',strtotime($plan->week_start)) }} – {{ date('d/m/Y',strtotime($plan->dateFor(6))) }} · {{ $plan->items_count }} dòng</p></article>
@endforeach
</div><div id="pages"><x-pager :pages="$plans"/></div>
</x-shell>
