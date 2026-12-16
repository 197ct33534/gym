@props(['conversion','current'])
<option value="serving" @selected($current==='serving')>Suất · {{ (float)$conversion['serving_size'] }} {{ $conversion['base_unit'] }}</option>
@foreach(['g','ml'] as $unit)
@if($conversion['base_unit']===$unit || !empty($conversion['density_g_ml']))
<option value="{{ $unit }}" @selected($current===$unit)>{{ $unit }}</option>
@endif
@endforeach
