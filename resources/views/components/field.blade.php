@props(['name','label','type'=>'text','value'=>null])
<label>{{ $label }}
<input name="{{ $name }}" type="{{ $type }}" @if($type !== 'password') value="{{ old($name,$value) }}" @endif {{ $attributes }}>
</label>
