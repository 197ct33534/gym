<x-shell title="AI Coach">
<div class="flex justify-between items-center mb-5"><h1>AI Coach</h1>@if($enabled && $thread)<a class="chip" href="/conversations">+ Hỏi mới</a>@endif</div>
<div class="grid lg:grid-cols-3 gap-5">
<section class="lg:col-span-2 min-w-0 space-y-4">
@php($waiting=false)
@if($thread)
@foreach($thread->messages as $message)
<article class="tile break-words {{ $message->role==='user'?'ml-6':'mr-6' }}">
<p class="muted">{{ $message->role==='user'?'Bạn':'FIT90' }} · {{ date('d/m/Y',strtotime($message->context_date)) }}</p>
@if($message->status==='completed')
<p class="whitespace-pre-line">{{ $message->content }}</p>
@elseif($message->status==='failed')
<p class="text-amber-300">Chưa thể trả lời. Bạn có thể gửi lại câu hỏi.</p>
@else
@php($waiting=true)
<p role="status">Đang đối chiếu dữ liệu…</p>
@endif
</article>
@endforeach
@elseif($enabled)
<section class="coach-intro"><h2>Bạn muốn xem gì hôm nay?</h2>
<p class="muted">Chọn một câu hỏi để điền vào ô bên dưới. Coach chỉ đọc dữ liệu của bạn.</p>
@foreach(['Tôi còn bao nhiêu kcal và đạm hôm nay?','Gợi ý một bữa ăn từ kho thực phẩm.','Lịch tập hôm nay có những bài nào?'] as $question)
<button type="button" data-question="{{ $question }}">{{ $question }} <x-icon name="arrow" :size="17"/></button>
@endforeach</section>
@endif
@if($waiting)
<script>setTimeout(()=>location.reload(),4000)</script>
@elseif($enabled)
<form method="post" class="tile space-y-4">
@csrf
<input type="hidden" name="request_uuid" value="{{ Str::uuid() }}">
<label>Câu hỏi<textarea required class="w-full bg-zinc-900 p-3 rounded-xl" rows="3" maxlength="1200" name="question" placeholder="Bữa tối ăn gì để đủ đạm?">{{ old('question') }}</textarea></label>
<label><input type="checkbox" class="w-auto" required name="consent" value="1"> Tôi đồng ý gửi câu hỏi, tin nhắn gần đây, mức vận động, mục tiêu, dữ liệu ăn uống, tên món và lịch tập đến {{ app(\App\Services\FitnessAI::class)->label() }}.</label>
<button class="primary">Hỏi Coach</button>
</form>
@else
<p class="tile">AI Coach hiện chưa khả dụng. Bạn vẫn có thể xem lịch sử, <a href="/dashboard">tổng quan</a> và <a href="/workout-plans">lịch tập</a>.</p>
@endif
@if($thread)
<form method="post" action="/conversations/{{ $thread->id }}" data-confirm="Xóa vĩnh viễn hội thoại và toàn bộ tin nhắn?" data-accept="Xóa">@csrf @method('DELETE')<button class="text-red-300">Xóa hội thoại</button></form>
@endif
</section>
<aside class="tile min-w-0 self-start"><h2>Lịch sử</h2>
@forelse($threads as $row)
<a href="/conversations/{{ $row->id }}/messages" class="block py-3 border-b border-zinc-800 break-words">{{ $row->title }}</a>
@empty<p class="muted">Chưa có hội thoại.</p>@endforelse
@if($threads->previousPageUrl())<a href="{{ $threads->previousPageUrl() }}">Mới hơn</a>@endif
@if($threads->nextPageUrl())<a href="{{ $threads->nextPageUrl() }}">Cũ hơn</a>@endif
</aside></div>
</x-shell>
