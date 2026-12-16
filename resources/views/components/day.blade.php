@props(['date','title'])
<div class="flex flex-wrap gap-4 items-center justify-between mb-6">
<h1>{{ $title }}</h1>
<form class="flex gap-2 items-end flex-wrap" method="get">
<label>Ngày<input name="date" type="date" value="{{ $date }}" required></label>
<button class="chip">Xem</button>
</form>
</div>
