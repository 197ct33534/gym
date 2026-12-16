<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = $request->user()->profile;
        if ($profile) {
            Gate::authorize('view', $profile);
        }

        return view('profile.edit', ['values' => $profile?->toArray() ?? config('onboarding.profile'), 'new' => ! $profile]);
    }

    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->profile()->firstOrFail();
        Gate::authorize('view', $profile);

        return response()->json(['data' => $profile]);
    }

    public function update(ProfileRequest $request): JsonResponse|RedirectResponse
    {
        $profile = $request->user()->profile()->firstOrNew();
        $profile->fill($request->validated());
        if ($profile->isDirty('age')) {
            $profile->age_as_of = now($profile->timezone)->toDateString();
        }
        $created = ! $profile->exists;
        $profile->save();
        $request->user()->setRelation('profile', $profile);
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['data' => $profile->refresh()], $created ? 201 : 200);
        }

        return redirect()->route($created ? 'goals.index' : 'profile.edit')->with('status', 'Đã lưu hồ sơ.');
    }
}
