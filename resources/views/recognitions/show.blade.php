<x-shell title="Kiểm tra khẩu phần">
<a href="/recognitions">← Ảnh bữa ăn</a>
<h1>{{ \App\Models\MealLog::SLOTS[$d->slot] }} · {{ date('d/m/Y',strtotime($d->logged_on)) }}</h1>
<div class="space-y-4 my-4">
<h2>{{ $d->label() }}</h2>
@if(in_array($d->status,['pending','processing']))
<a class="chip" href="/recognitions/{{ $d->id }}">Cập nhật trạng thái</a>
<script>setTimeout(()=>location.reload(),5000)</script>
@elseif($d->status==='confirmed')
<a href="/diary?date={{ $d->logged_on }}">Mở nhật ký</a>
@elseif($d->status==='failed')
<p>Không phân tích được ảnh. Bạn có thể gửi ảnh khác hoặc <a href="/diary#add">ghi thủ công</a>.</p>
@elseif($d->proposal)
<section class="tile grid sm:grid-cols-2 gap-4">
<img src="/recognitions/{{ $d->id }}/photo" class="rounded-xl max-h-64" alt="Bữa ăn chờ duyệt">
<div><h2>AI ước tính</h2>
@forelse($d->proposal['foods'] as $food)
<p>{{ $food['name'] }} · {{ $food['preparation'] }} · {{ $food['min_g']===null?'Chưa rõ lượng':$food['min_g'].' – '.$food['max_g'].' g' }}</p>
@empty<p>Ảnh chưa đủ rõ. Hãy tự chọn món hoặc hủy ảnh.</p>@endforelse
<p class="mt-3 text-lime-300">{{ $d->proposal['question'] }}</p></div>
</section>
@if($d->status==='ready' && !$errors->any())
<section class="tile" id="preview">
<h2>Tổng ước tính · giá trị chọn và khoảng</h2>
<p>{{ $d->answers['detail'] }}</p>
<x-ranges :ranges="$d->answers['totals']"/>
@foreach($d->answers['snapshots'] as $line)
<details><summary>{{ $line['name'] }} · {{ $line['amount'] }} {{ $line['unit'] }} · {{ (float)$line['kcal'] }} kcal</summary>
<p>{{ $line['conversion']['source'] }} · {{ $line['conversion']['preparation'] }}</p>
<x-ranges :ranges="$line['ranges']"/></details>
@endforeach
<form method="post" action="/recognitions/{{ $d->id }}/confirm" class="mt-4 space-y-3">
@csrf<input type="hidden" name="revision" value="{{ $d->revision }}">
<label><input class="w-auto" required type="checkbox" name="confirmed" value="1"> Tôi đã kiểm tra các giá trị trên và đồng ý ghi vào nhật ký.</label>
<button class="primary">Xác nhận ghi bữa ăn</button>
</form>
</section>
@endif
<form id="portions" method="post" class="tile space-y-4">
@csrf @method('PATCH')
<input type="hidden" name="revision" value="{{ $d->revision }}">
<h2>Đối chiếu với kho thực phẩm</h2>
<label>Bạn ăn bao nhiêu, chế biến thế nào, có dầu hoặc sốt không?
<textarea required maxlength="500" name="detail">{{ old('detail',$d->answers['detail']??'') }}</textarea></label>
<p class="muted">Chọn đúng thực phẩm, kể cả dầu và sốt. Chỉ các dòng bên dưới được dùng để tính. Nếu đã cân, nhập cùng một số vào cả ba ô.</p>
<div id="rows" class="space-y-3"></div>
<template id="portion">
<fieldset class="border-t border-zinc-700 pt-3">
<label>Thực phẩm<select required data-key="food_id"><option value="">Chọn món</option>
@foreach($foods as $f)<option value="{{ $f->id }}">{{ $f->name }} · {{ $f->preparation }} · 1 suất = {{ (float)$f->serving_size }} {{ $f->base_unit }} · {{ $f->source }}</option>@endforeach
</select></label>
<div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
<label>Đơn vị<select data-key="unit"><option>g</option><option>ml</option><option value="serving">Suất</option></select></label>
@foreach(['min'=>'Tối thiểu','amount'=>'Lượng chọn','max'=>'Tối đa'] as $k=>$title)
<label>{{ $title }}<input required type="number" min="0.000001" step="0.000001" data-key="{{ $k }}"></label>
@endforeach
</div>
<button type="button" class="text-red-300">Bỏ dòng</button>
</fieldset>
</template>
<button class="chip" type="button" id="plus">+ Thêm món</button>
<button class="primary">Tính lại và xem trước</button>
</form>
@php($initial=old('items',$d->answers['items']??collect($d->proposal['foods'])->map(fn($f)=>['min'=>$f['min_g'],'max'=>$f['max_g']])->all()))
<script>
const container=document.querySelector('#rows'), plus=document.querySelector('#plus');
function updateRows(){
 const rows=[...container.children];
 rows.forEach((row,i)=>{
 row.querySelector('button').disabled=rows.length===1;
 row.querySelectorAll('[data-key]').forEach(el=>el.name='items['+i+']['+el.dataset.key+']');
 });
 plus.disabled=rows.length>=12;
}
function appendRow(values={}){
 const row=document.querySelector('#portion').content.firstElementChild.cloneNode(true);
 row.querySelectorAll('[data-key]').forEach(el=>el.value=values[el.dataset.key]??el.value);
 row.querySelector('button').onclick=()=>{row.remove();updateRows()};
 container.append(row);updateRows();
}
const initial={{ Js::from($initial) }};
(initial.length?initial:[{}]).forEach(appendRow);
const invalidate=()=>document.querySelector('#preview')?.remove();
document.querySelector('#portions').addEventListener('input',invalidate);
container.addEventListener('click',event=>{if(event.target.matches('button'))invalidate()});
plus.onclick=()=>{invalidate();appendRow()};
</script>
@endif
@if($d->status!=='confirmed')
<form action="/recognitions/{{ $d->id }}" method="post">@csrf @method('DELETE')<button class="text-red-300">Hủy và xóa ảnh tạm</button></form>
@endif
</div>
</x-shell>
