<section id="add" class="panel space-y-4 scroll-mt-4">
<div class="flex justify-between items-center gap-3"><h2>Ghi món</h2><a href="/foods/create">+ Tạo món riêng</a></div>
<div class="flex items-end flex-wrap gap-3">
<label class="grow">Tìm thực phẩm<input type="search" wire:model.live.debounce.250ms="query" placeholder="Tên món" maxlength="120"></label>
<button type="button" class="chip" wire:click="$toggle('favorites')" aria-pressed="{{ $favorites?'true':'false' }}"><x-icon name="star" :size="17"/> Yêu thích</button>
</div>
<div class="ingredient-options">
@forelse($foods as $food)
<button class="text-left p-3 bg-zinc-950 rounded-xl hover:ring-1 ring-lime-300 min-w-0 break-words" type="button" wire:key="option-{{ $food->id }}" wire:click="add({{ $food->id }})" wire:loading.attr="disabled" @disabled(count($items)>=30)>
<span class="text-lime-300">+ </span>{{ $food->name }}<span class="block muted">{{ $food->preparation }} · {{ (float)$food->nutrition->kcal }} kcal / {{ (float)$food->nutrition->basis_qty }} {{ $food->base_unit }}</span>
</button>
@empty<p>Không có món phù hợp.</p>@endforelse
</div>
<x-pager :pages="$foods" live/>
<form method="post" action="/meals" enctype="multipart/form-data" class="space-y-4" onsubmit="this.querySelector('[type=submit]').disabled=true">
@csrf
<input type="hidden" name="request_uuid" value="{{ $uuid }}">
<input type="hidden" name="logged_on" value="{{ $date }}">
<label>Ghi vào ngày {{ date('d/m/Y',strtotime($date)) }}<select name="slot" wire:model="slot">
@foreach(\App\Models\MealLog::SLOTS as $key=>$name)<option value="{{ $key }}" @selected($slot===$key)>{{ $name }}</option>@endforeach
</select></label>
@foreach($items as $i=>$row)
@php($food=$selected->get($row['food_id']))
<div class="tile" wire:key="entry-{{ $i }}-{{ $row['food_id'] }}">
<div class="flex justify-between items-center gap-2"><strong>{{ $food?->name ?? 'Món không còn khả dụng' }}</strong><button type="button" class="text-red-300" wire:click="remove({{ $i }})">Bỏ</button></div>
@if($food)
<input type="hidden" name="items[{{ $i }}][food_id]" value="{{ $food->id }}">
<div data-portion data-base="{{ $food->base_unit }}" data-serving="{{ $food->serving_size }}" data-density="{{ $food->density_g_ml }}">
<div class="grid grid-cols-2 gap-3">
<label>Lượng<input required type="number" min="0.000001" step="0.000001" wire:model="items.{{ $i }}.amount" name="items[{{ $i }}][amount]" value="{{ $row['amount'] }}"></label>
<label>Đơn vị<select wire:model="items.{{ $i }}.unit" name="items[{{ $i }}][unit]"><x-units :conversion="$food" :current="$row['unit']"/></select></label>
</div>
<output class="muted block mt-2" aria-live="polite"></output>
</div>
@endif
</div>
@endforeach
<div wire:ignore><label>Ảnh bữa ăn · tùy chọn<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><p class="muted">JPEG, PNG hoặc WebP · tối đa 5 MiB, 4096 × 4096 px. Ảnh mới thay ảnh cũ của bữa.</p></div>
@if(count($items))<button type="submit" wire:loading.attr="disabled" class="primary w-full">Lưu {{ count($items) }} món</button>
@else<p class="muted">Chọn món bằng dấu + để nhập định lượng.</p>@endif
</form>
</section>
