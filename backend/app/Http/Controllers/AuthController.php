<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Password};
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function register(RegisterRequest $request)
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']));
        Auth::login($user);
        $request->session()->regenerate();
        return response()->json(['data' => $user], 201);
    }
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:200']);
        $data['email'] = mb_strtolower($data['email']);
        if (!Auth::attempt($data)) {
            throw ValidationException::withMessages(['email' => 'Неверный email или пароль.']);
        }
        $request->session()->regenerate();
        return response()->json(['data' => $request->user()]);
    }
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->noContent();
    }
    public function me(Request $request)
    {
        return response()->json(['data' => $request->user()]);
    }
    public function forgot(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255']);
        Password::sendResetLink(['email' => mb_strtolower($data['email'])]);
        return response()->json(['data' => ['message' => 'Если адрес зарегистрирован, на него отправлена ссылка для восстановления.']]);
    }
    public function reset(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'token' => 'required|string|max:200', 'password' => ['required', 'confirmed', PasswordRule::min(12)->letters()->numbers()]]);
        $data['email'] = mb_strtolower($data['email']);
        $data['password_confirmation'] = $request->input('password_confirmation');
        $status = Password::reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Ссылка недействительна или устарела. Запросите новую.']);
        }
        return response()->json(['data' => ['message' => 'Пароль изменён. Теперь можно войти.']]);
    }
}
