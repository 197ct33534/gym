<x-shell title="Tiến độ">
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
<h1>Tiến độ cơ thể</h1>
<form method="get" class="flex gap-2 items-end flex-wrap">
<input name="days" type="hidden" value="{{ $days }}">
<label>Ngày kết thúc<input type="date" name="date" required max="{{ $today }}" value="{{ $date }}"></label>
<button class="chip">Xem</button>
</form>
</div>
<form action="/progress" method="post" id="record" class="tile mb-6 space-y-4">
@csrf
<input type="hidden" name="days" value="{{ $days }}">
<h2 class="marker">Ghi số đo</h2>
<div class="grid gap-3 grid-cols-2 sm:grid-cols-3 [&>label:first-child]:col-span-2 sm:[&>label:first-child]:col-span-1">
<x-field type="date" name="logged_on" label="Ngày đo" :max="$today" :value="$date" required/>
<x-field type="number" name="kg" label="Cân nặng (kg)" min="0.01" max="999.99" step="0.01" inputmode="decimal"/>
<x-field type="number" name="waist_cm" label="Vòng bụng (cm)" min="0.01" max="999.99" step="0.01" inputmode="decimal"/>
</div>
<div class="flex flex-wrap justify-between items-center gap-3">
<p class="muted">Nhập một hoặc cả hai chỉ số. Sửa số đo đã có trong lịch sử.</p>
<button class="primary w-full sm:w-auto">Lưu số đo</button>
</div>
</form>
<livewire:measurements :date="$date" :days="$days" :today="$today"/>
</x-shell>
