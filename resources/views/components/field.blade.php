@props(['name','label','type'=>'text','value'=>null])
<label>{{ $label }}
<input name="{{ $name }}" type="{{ $type }}" @if($type !== 'password') value="{{ $attributes->get('inputmode')==='decimal' && $type==='text' ? str_replace('.', ',', (string)old($name,$value)) : old($name,$value) }}" @endif {{ $attributes }}>
</label>
