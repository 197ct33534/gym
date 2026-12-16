<x-shell title="Nhận diện bữa ăn">
<a href="/diary">← Nhật ký</a>
<h1>Nhận diện bữa ăn</h1>
<section class="tile my-5 photo-upload">
@if($enabled)
<form method="post" enctype="multipart/form-data" action="/recognitions" class="space-y-4">
@csrf
<div class="fields">
<label>Ngày ăn<input required type="date" name="logged_on" value="{{ old('logged_on',$today) }}" max="{{ $today }}"></label>
<label>Bữa<select name="slot">@foreach(\App\Models\MealLog::SLOTS as $key=>$name)<option value="{{ $key }}" @selected(old('slot')===$key)>{{ $name }}</option>@endforeach</select></label>
</div>
<label class="drop-area"><x-icon name="camera" :size="32"/>Ảnh JPEG, PNG hoặc WebP · tối đa 5 MB, 4096 × 4096 px<input required type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
<p class="muted">Chỉ chụp món ăn. FIT90 xóa ảnh tạm sau 24 giờ theo lịch dọn. Bạn sẽ kiểm tra khẩu phần và xác nhận trước khi ghi món.</p>
<label><input required type="checkbox" name="consent" value="1" class="w-auto"> Tôi đồng ý gửi ảnh này đến {{ app(\App\Services\FitnessAI::class)->label() }} để phân tích.</label>
<button class="primary">Phân tích ảnh</button>
</form>
@else
<p>Nhận diện ảnh hiện chưa khả dụng. Bạn vẫn có thể <a href="/diary#add">ghi món thủ công</a>.</p>
@endif
</section>
<h2>Bản nháp trong 24 giờ</h2>
@forelse($drafts as $draft)
<a class="tile block my-2" href="/recognitions/{{ $draft->id }}">{{ date('d/m/Y',strtotime($draft->logged_on)) }} · {{ \App\Models\MealLog::SLOTS[$draft->slot] }} · #{{ $draft->id }} — {{ $draft->label() }} →</a>
@empty<p class="muted">Chưa có ảnh chờ duyệt.</p>@endforelse
</x-shell>
