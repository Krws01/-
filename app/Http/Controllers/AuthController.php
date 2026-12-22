<?php

namespace App\Http\Controllers;

use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(
            ['phone' => ['required', 'string', 'max:24'], 'password' => ['required', 'string', 'max:255']],
            ['phone.required' => 'رقم الجوال مطلوب.', 'password.required' => 'كلمة المرور مطلوبة.']
        );

        $phone = Phone::normalize($data['phone']);
        $secret = (string) config('app.key');
        $phoneKey = 'login:phone:'.hash_hmac('sha256', $phone, $secret);
        $ipKey = 'login:ip:'.hash_hmac('sha256', (string) $request->ip(), $secret);

        if (RateLimiter::tooManyAttempts($phoneKey, 8) || RateLimiter::tooManyAttempts($ipKey, 10)) {
            Log::channel('security')->notice('auth.login_rate_limited', [
                'ip' => $request->ip(),
                'identity_hash' => hash_hmac('sha256', $phone, $secret),
            ]);

            return back()->withInput($request->only('phone'))
                ->withErrors(['phone' => 'محاولات الدخول كثيرة. انتظر دقيقة ثم جرّب مرة ثانية.']);
        }

        RateLimiter::hit($phoneKey, 60);
        RateLimiter::hit($ipKey, 60);

        $credentials = [
            'phone'     => $phone,
            'password'  => $data['password'],
            'is_active' => true,
        ];

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            Log::channel('security')->warning('auth.login_failed', [
                'ip' => $request->ip(),
                'identity_hash' => hash_hmac('sha256', $phone, $secret),
            ]);

            return back()->withInput($request->only('phone'))
                ->withErrors(['phone' => 'بيانات الدخول غير صحيحة أو الحساب غير مفعّل.']);
        }

        RateLimiter::clear($phoneKey);
        RateLimiter::clear($ipKey);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
