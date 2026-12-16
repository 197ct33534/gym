<div class="space-y-3">
<div class="flex gap-3 flex-wrap items-end">
<label class="grow">Tìm nguyên liệu<input wire:model.live.debounce.250ms="query" type="search" maxlength="120" placeholder="Tên thực phẩm" wire:keydown.enter.prevent></label>
<button class="chip" type="button" wire:click="$toggle('favorites')" aria-pressed="{{ $favorites?'true':'false' }}"><x-icon name="star" :size="17"/> Yêu thích</button>
</div>
@forelse($foods as $food)
<button type="button" class="block text-left w-full border-b border-zinc-800 py-2 break-words" wire:key="food-{{ $food->id }}" wire:click="choose({{ $food->id }})">
<span class="text-lime-300">{{ $selected===$food->id?'✓':'+' }} {{ $food->name }}</span>
<span class="muted block">{{ $food->preparation }} · {{ (float)$food->nutrition->kcal }} kcal / {{ (float)$food->nutrition->basis_qty }} {{ $food->base_unit }}</span>
</button>
@empty<p>Không tìm thấy nguyên liệu.</p>@endforelse
<x-pager :pages="$foods" live/>
@if($choice)
<input type="hidden" name="food_id" value="{{ $selected }}">
<p class="break-words">Đã chọn <strong class="text-lime-300">{{ $choice['name'] }}</strong> · {{ $choice['preparation'] }}</p>
<label>Đơn vị<select name="unit" wire:model="unit" wire:key="unit-{{ $selected }}"><x-units :conversion="$choice" :current="$unit"/></select></label>
@else<p class="muted">Chọn một nguyên liệu để nhập định lượng.</p>@endif
</div>
