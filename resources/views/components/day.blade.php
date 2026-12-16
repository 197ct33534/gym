@props(['date','title'])
@php($day=\Carbon\CarbonImmutable::parse($date))
<div class="dayhead">
<h1>{{ $title }}</h1>
<div class="daytools">
<form method="get" class="daypicker">
<a aria-label="Ngày trước" href="?date={{ $day->subDay()->toDateString() }}"><x-icon name="left" :size="16"/></a>
<label><span class="sr-only">Ngày xem</span><input name="date" type="date" value="{{ $date }}" onchange="if(this.value && this.validity.valid)this.form.requestSubmit()" required></label>
<a aria-label="Ngày sau" href="?date={{ $day->addDay()->toDateString() }}"><x-icon name="right" :size="16"/></a>
<noscript><button>Xem</button></noscript>
</form>
<a class="primary" href="/diary?date={{ $date }}#add"><x-icon name="plus" :size="18"/> Ghi món</a>
</div>
</div>
