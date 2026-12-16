<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use App\Services\MealPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AccountController extends Controller
{
    public function password(AccountRequest $request)
    {
        $request->user()->forceFill(['password' => Hash::make($request->validated('password')), 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();

        return redirect('/profile')->with('status', 'Đã thay đổi mật khẩu.');
    }

    public function photo(Request $request)
    {
        $path = $request->user()->profile?->avatar_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'avatar.jpg', ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function avatar(AccountRequest $request, MealPhoto $photos)
    {
        $user = $request->user();
        $path = $photos->store($request->file('avatar'), $user->id, 'avatars');
        try {
            $previous = DB::transaction(function () use ($user, $path) {
                $profile = $user->profile()->lockForUpdate()->firstOrFail();
                $old = $profile->avatar_path;
                $profile->avatar_path = $path;
                $profile->save();

                return $old;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        $user->unsetRelation('profile');
        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return redirect('/profile')->with('status', 'Đã cập nhật ảnh đại diện.');
    }
}
