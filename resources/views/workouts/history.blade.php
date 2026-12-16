<x-shell title="Lịch sử tập">
<a href="/workout-plans">← Lịch tuần</a>
<h1 class="mb-5">Lịch sử tập</h1>
@forelse($logs as $log)
<article class="tile mb-3">
<p class="muted">{{ date('d/m/Y',strtotime($log->logged_on)) }} · {{ $log->sets_count }} hiệp</p>
<h2>{{ $log->plan_snapshot['title'] }}</h2>
<a href="/workouts/{{ $log->id }}">{{ $log->finished_at?'Đã hoàn tất · Xem chi tiết':'Tiếp tục tập' }} →</a>
</article>
@empty<p>Chưa có buổi tập.</p><a href="/workout-plans" class="primary mt-4">Chọn buổi để bắt đầu</a>@endforelse
<div id="pages"><x-pager :pages="$logs"/></div>
</x-shell>
