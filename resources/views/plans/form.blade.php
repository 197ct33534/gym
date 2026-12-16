<x-shell title="Nguyên liệu">
<a href="/meal-plans/{{ $menu->id }}">← Thực đơn</a>
<form class="tile space-y-4" action="/meal-plans/{{ $menu->id }}/items{{ $line?'/'.$line->id:'' }}" method="post">
@csrf @if($line) @method('PATCH') @endif
<h1>{{ $line?'Sửa nguyên liệu':'Thêm nguyên liệu' }}</h1>
<div class="fields">
<label>Ngày<select name="day_offset">
@foreach(range(0,6) as $i)<option value="{{ $i }}" @selected(old('day_offset',$line?->day_offset??request('day',0))==$i)>{{ date('d/m/Y',strtotime($menu->dateFor($i))) }}</option>@endforeach
</select></label>
<label>Bữa<select name="slot">
@foreach(\App\Models\MealLog::SLOTS as $key=>$label)<option value="{{ $key }}" @selected(old('slot',$line?->slot??request('slot'))===$key)>{{ $label }}</option>@endforeach
</select></label>
</div>
<x-field name="recipe" label="Tên món · dùng cùng tên để nhóm nguyên liệu" :value="$line?->recipe" required maxlength="120"/>
<livewire:meal-planner :original="$line?->conversion" :unit="$line?->unit??'g'"/>
<x-field name="amount" label="Định lượng" type="number" min="0.000001" step="0.000001" :value="$line?->amount" required/>
<button class="primary">Lưu nguyên liệu</button>
</form>
@if($line)<form method="post" action="/meal-plans/{{ $menu->id }}/items/{{ $line->id }}" data-confirm="Xóa dòng này khỏi thực đơn?" data-accept="Xóa">@csrf @method('DELETE')<button class="text-red-300">Xóa nguyên liệu</button></form>@endif
</x-shell>
