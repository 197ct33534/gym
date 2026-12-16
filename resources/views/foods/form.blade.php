<x-shell title="Món riêng">
<a href="/foods">← Kho thực phẩm</a>
<form method="post" action="/foods{{ $food?'/'.$food->id:'' }}" class="panel space-y-5">
@csrf @if($food) @method('PUT') @endif
<h1>{{ $food?'Sửa món riêng':'Thêm món riêng' }}</h1>
<div class="fields">
@foreach(['name'=>'Tên thực phẩm','preparation'=>'Trạng thái / cách chế biến','source'=>'Nguồn (nhãn sản phẩm, tài liệu…)','serving_label'=>'Tên khẩu phần (ví dụ 1 hộp)'] as $key=>$label)
<x-field :name="$key" :label="$label" :value="$food?->$key" required/>
@endforeach
<label>Đơn vị gốc<select name="base_unit">@foreach(['g','ml'] as $unit)<option @selected(old('base_unit',$food?->base_unit)===$unit)>{{ $unit }}</option>@endforeach</select></label>
<x-field name="serving_size" label="Lượng mỗi suất (đơn vị gốc)" :value="$food?->serving_size" type="number" min="0.000001" step="0.000001" required/>
<x-field name="density_g_ml" label="Mật độ (g/ml) · tùy chọn" :value="$food?->density_g_ml" type="number" step="0.000001" min="0.000001"/>
</div>
<h2>Dinh dưỡng theo nguồn</h2><p class="muted">Nhập số liệu cho đúng lượng tham chiếu bên dưới. Không dùng số 0 thay cho thông tin còn thiếu.</p>
<div class="fields">
@foreach(['basis_qty'=>'Lượng tham chiếu (đơn vị gốc)','kcal'=>'Năng lượng (kcal)','protein_g'=>'Protein (g)','carbs_g'=>'Carb (g)','fat_g'=>'Chất béo (g)'] as $key=>$label)
<x-field :name="$key" :label="$label" :value="$food?->nutrition?->$key ?? ($key==='basis_qty'?100:null)" type="number" :min="$key==='basis_qty'?'0.000001':'0'" :step="$key==='basis_qty'?'0.000001':'0.001'" required/>
@endforeach
</div><button class="primary">Lưu món</button></form>
@if($food)<form method="post" action="/foods/{{ $food->id }}" class="mt-6" data-confirm="Xóa món này khỏi kho?" data-accept="Xóa">@csrf @method('DELETE')<button class="text-red-300">Xóa khỏi kho</button></form>@endif
</x-shell>
