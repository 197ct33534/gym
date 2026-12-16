@props(['label', 'placeholder'])
<div class="food-query grow" x-data>
<label>{{ $label }}
<input type="search" x-ref="term" wire:model.live="query" maxlength="120" placeholder="{{ $placeholder }}"
       x-on:search="if ($wire.query !== $el.value) $wire.$set('query', $el.value)"
       x-on:change="if ($wire.query !== $el.value) $wire.$set('query', $el.value)"
       x-on:keydown.enter.prevent>
</label>
<button type="button" aria-label="Xóa tìm kiếm" class="clear-query"
        x-on:click="$refs.term.value = ''; $refs.term.dispatchEvent(new Event('input', { bubbles: true })); $refs.term.focus()">Xóa</button>
</div>
