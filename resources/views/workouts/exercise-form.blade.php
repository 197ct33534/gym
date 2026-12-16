<form method="post" action="/exercises{{ $exercise?'/'.$exercise->id:'' }}" class="tile space-y-3">
@csrf @if($exercise) @method('PUT') @endif
<label>Tên bài<input name="name" value="{{ $exercise?->name }}" maxlength="100" required></label>
<label>Nhóm cơ<input name="muscle_group" value="{{ $exercise?->muscle_group }}" maxlength="80" required></label>
<label>Ghi chú<input name="instructions" value="{{ $exercise?->instructions }}" maxlength="2000"></label>
<button class="primary">{{ $exercise?'Lưu bài':'Thêm bài riêng' }}</button>
</form>
