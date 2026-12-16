<div>
<div class="flex flex-wrap gap-3 items-end mb-5">
<label class="grow">Tên món<input type="search" wire:model.live.debounce.250ms="query" maxlength="120" placeholder="Thử “ức gà” hoặc “uc ga”"></label>
<button type="button" wire:click="$toggle('favorites')" aria-pressed="{{ $favorites?'true':'false' }}" class="chip {{ $favorites?'text-lime-300':'' }}">{{ $favorites?'★':'☆' }} Yêu thích</button>
</div>
<div class="grid sm:grid-cols-2 gap-3">
@forelse($foods as $food)
<article class="tile" wire:key="food-{{ $food->id }}">
<div class="flex justify-between items-start gap-2">
<h2>{{ $food->name }}</h2>
<button class="min-w-11 text-lime-300 text-2xl" type="button" wire:click="toggle({{ $food->id }})" aria-label="Yêu thích {{ $food->name }}" aria-pressed="{{ $stars->contains($food->id)?'true':'false' }}">{{ $stars->contains($food->id)?'★':'☆' }}</button></div>
<p class="muted">{{ $food->preparation }} · {{ (float)$food->nutrition->basis_qty }} {{ $food->base_unit }}</p>
<x-macros :data="$food->nutrition"/>
<p class="muted">1 {{ $food->serving_label }} = {{ (float)$food->serving_size }} {{ $food->base_unit }}</p>
@if($food->fdc_id)<a class="text-sm" href="{{ $food->nutrition->source_ref }}" target="_blank" rel="noopener">{{ $food->source }} ↗</a>
@else<p class="muted">Nguồn · {{ $food->source }}</p><a href="/foods/{{ $food->id }}/edit">Sửa món</a>@endif
</article>
@empty<p>Không tìm thấy món phù hợp.</p>@endforelse
</div>
<div class="mt-6"><x-pager :pages="$foods" live/></div>
</div>
