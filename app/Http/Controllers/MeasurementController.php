<?php

namespace App\Http\Controllers;

use App\Actions\RecordMeasurements;
use App\Http\Requests\MeasurementRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class MeasurementController extends Controller
{
    public function page(Request $request)
    {
        if (! $request->user()->profile) {
            return redirect('/profile');
        }
        $today = now($request->user()->profile->timezone)->toDateString();
        $options = $request->validate(['days' => 'sometimes|integer|in:7,30,90', 'date' => 'sometimes|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:'.$today]);

        return view('measurements', ['date' => $options['date'] ?? $today, 'days' => (int) ($options['days'] ?? 30), 'today' => $today]);
    }

    public function index(MeasurementRequest $request, string $metric)
    {
        $user = $request->user();
        $to = $request->validated('to', now($user->profile->timezone)->toDateString());
        $from = $request->validated('from', CarbonImmutable::parse($to)->subDays(29)->toDateString());

        return $user->$metric()->whereBetween('logged_on', [$from, $to])->orderByDesc('logged_on')->paginate(90);
    }

    public function show(MeasurementRequest $request, string $metric, int $id)
    {
        return response()->json(['data' => $request->user()->$metric()->findOrFail($id)]);
    }

    public function store(MeasurementRequest $request, RecordMeasurements $action, ?string $metric = null)
    {
        $saved = $action->create($request->user(), $request->validated());
        if ($request->is('api/*')) {
            return response()->json(['data' => $saved[$metric]], 201);
        }

        return $this->back($request, $request->validated('logged_on'));
    }

    public function update(MeasurementRequest $request, RecordMeasurements $action, string $metric, int $id)
    {
        $row = $action->update($request->user(), $metric, $id, $request->validated());
        if ($request->is('api/*')) {
            return response()->json(['data' => $row]);
        }

        return $this->back($request, $row->logged_on);
    }

    public function destroy(MeasurementRequest $request, string $metric, int $id)
    {
        $request->user()->$metric()->findOrFail($id)->delete();

        return $request->is('api/*') ? response()->noContent() : back()->with('status', 'Đã xóa số đo.');
    }

    private function back(MeasurementRequest $request, string $date)
    {
        return redirect()->route('progress', ['date' => $date, 'days' => $request->validated('days', 30)])->with('status', 'Đã lưu số đo.');
    }
}
