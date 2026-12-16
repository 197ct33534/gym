@props(['pages','live'=>false])
@if($pages->hasPages())
<nav aria-label="Phân trang" class="flex gap-3 justify-center items-center my-5">
@foreach([-1=>'Trước',1=>'Tiếp'] as $step=>$label)
@php($page=$pages->currentPage()+$step)
@if($step===1)<span class="muted">Trang {{ $pages->currentPage() }} @if(method_exists($pages,'lastPage'))/ {{ $pages->lastPage() }}@endif</span>@endif
@if($page<1 || ($step===1 && !$pages->hasMorePages()))
<button type="button" class="chip opacity-50" disabled>{{ $label }}</button>
@elseif($live)
<button type="button" class="chip" wire:click="gotoPage({{ $page }}, '{{ $pages->getPageName() }}')" wire:loading.attr="disabled">{{ $label }}</button>
@else
<a class="chip" href="{{ $pages->url($page) }}#pages">{{ $label }}</a>
@endif
@endforeach
</nav>
@endif
