<x-shell title="Hồ sơ">
<h1>{{ $new ? 'Thiết lập hồ sơ' : 'Hồ sơ của bạn' }}</h1>
<p class="mt-2 mb-6 text-zinc-400 break-all">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
<form method="post" action="/profile" class="space-y-5">
@csrf @method('PATCH')
<section class="panel space-y-5">
<h2 class="marker">Thông tin cơ thể</h2>
@if($new)<p class="text-zinc-400">Kiểm tra các giá trị gợi ý và nhập tuổi, mức vận động thực tế.</p>@endif
<div class="fields">
<x-field label="Tuổi" name="age" type="number" min="1" max="120" :value="$values['age']??null" required/>
<label>Giới tính<select name="sex" required>@foreach(config('onboarding.sex') as $key=>$label)<option value="{{ $key }}" @selected(old('sex',$values['sex'])===$key)>{{ $label }}</option>@endforeach</select></label>
@foreach(['height_cm'=>'Chiều cao (cm)','initial_kg'=>'Cân ban đầu (kg)','target_kg'=>'Cân mục tiêu (kg)'] as $name=>$label)
<x-field :label="$label" :name="$name" type="number" step="0.01" min="0.01" :value="$values[$name]" required/>
@endforeach
</div>
</section>
<section class="panel space-y-5">
<h2 class="marker">Sinh hoạt</h2>
<div class="fields">
<x-field label="Công việc" name="occupation" :value="$values['occupation']" required/>
<label>Mức vận động<select name="activity_level" required><option value="">Chọn mức vận động</option>@foreach(config('onboarding.activity_level') as $key=>$label)<option value="{{ $key }}" @selected(old('activity_level',$values['activity_level']??null)===$key)>{{ $label }}</option>@endforeach</select></label>
<x-field label="Buổi tập mỗi tuần" name="sessions_per_week" type="number" min="0" max="7" :value="$values['sessions_per_week']" required/>
<x-field label="Số bữa mỗi ngày" name="meals_per_day" type="number" min="1" max="12" :value="$values['meals_per_day']" required/>
<x-field label="Ngân sách ăn mỗi ngày (₫)" name="budget" type="number" min="0" step="0.01" placeholder="Không giới hạn" :value="$values['budget']??null"/>
<label>Đơn vị hiển thị số đo cơ thể<select name="body_units"><option value="metric">kg và cm</option><option value="imperial" @selected(old('body_units',$values['body_units']??'metric')==='imperial')>lb và in</option></select><span class="muted">Áp dụng cho tổng quan, biểu đồ và báo cáo. Nhập liệu bằng kg và cm.</span></label>
<label>Múi giờ<input name="timezone" list="zones" value="{{ old('timezone',$values['timezone']) }}" required autocomplete="off"><datalist id="zones">@foreach(timezone_identifiers_list() as $zone)<option value="{{ $zone }}"></option>@endforeach</datalist></label>
</div>
</section>
<button class="primary">{{ $new ? 'Lưu và tiếp tục' : 'Lưu hồ sơ' }}</button>
</form>
@if(!$new)
<form class="tile my-5 space-y-3" method="post" action="/profile/avatar" enctype="multipart/form-data">
@csrf
<h2 class="marker">Ảnh đại diện</h2>
@if(auth()->user()->profile->avatar_path)<img src="/profile/avatar" alt="Ảnh đại diện" class="size-20 object-cover rounded-full">@endif
<label>JPEG, PNG hoặc WebP · tối đa 2 MB, 2048 × 2048 px<input type="file" name="avatar" required accept="image/png,image/jpeg,image/webp"></label>
<button class="chip">Cập nhật ảnh</button>
</form>
<details class="tile" @if($errors->hasAny(['current_password','password'])) open @endif>
<summary class="cursor-pointer font-semibold">Đổi mật khẩu</summary>
<form class="mt-4 space-y-3" method="post" action="/profile/password">
@csrf @method('PUT')
<x-field name="current_password" type="password" label="Mật khẩu hiện tại" autocomplete="current-password" required/>
<x-field name="password" type="password" label="Mật khẩu mới" autocomplete="new-password" minlength="8" required/>
<x-field name="password_confirmation" type="password" label="Nhập lại mật khẩu mới" autocomplete="new-password" required/>
<button class="primary">Lưu mật khẩu mới</button>
</form></details>
@endif
</x-shell>
