<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\PasswordValidationRules;
use App\Http\Responses\AuthenticatedRedirect;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AccessController
{
    use PasswordValidationRules;

    public function dashboard(Request $request, AuthenticatedRedirect $redirect)
    {
        $url = $redirect->destination($request);

        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect()->to($url);
    }

    public function password(Request $request)
    {
        return $request->user()->must_change_password
            ? view('auth.change-temporary-password')
            : redirect()->route('dashboard');
    }

    public function update(Request $request, AuthenticatedRedirect $redirect)
    {
        abort_unless($request->user()->must_change_password, 403);
        $input = $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => [...$this->passwordRules(), 'different:current_password'],
        ]);

        $guard = Auth::guard('web');
        DB::transaction(function () use ($input, $guard) {
            $user = User::query()->lockForUpdate()->findOrFail($guard->id());
            abort_unless($user->is_active && $user->must_change_password, 403);
            if (! Hash::check($input['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => trans('auth.failed')]);
            }

            $user->forceFill([
                'password' => Hash::make($input['password']),
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ])->saveOrFail();
            $user->tokens()->delete();
            $guard->setUser($user);
            $guard->logoutOtherDevices($input['password']);
        });

        $request->session()->regenerate(true);

        return $redirect->toResponse($request);
    }
}
