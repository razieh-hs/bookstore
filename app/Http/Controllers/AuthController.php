<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:4',
        ], [
            'email.required' => 'ایمیل را وارد کنید',
            'email.email' => 'ایمیل نامعتبر است',
            'password.required' => 'رمز عبور را وارد کنید',
            'password.min' => 'رمز عبور حداقل ۴ کاراکتر است',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            if (Auth::user()->is_admin) {
                return redirect()->intended(route('admin.dashboard'))
                    ->with('success', 'خوش آمدی مدیر عزیز! 👑');
            }

            return redirect()->intended(route('profile.index'))
                ->with('success', 'خوش آمدی! به کتابستان وارد شدی 📚');
        }

        return back()->withErrors([
            'email' => 'ایمیل یا رمز عبور اشتباه است.',
        ])->onlyInput('email');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
            'security_question' => 'required|string',
            'security_answer' => 'required|string|min:2',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'security_question' => $data['security_question'],
            'security_answer' => Hash::make($data['security_answer']),
            'is_admin' => false,
        ]);

        Auth::login($user);

        return redirect()->route('profile.index')
            ->with('success', 'حسابت ساخته شد! خوش آمدی به کتابستان 🎉');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'با موفقیت خارج شدی. به امید دیدار! 👋');
    }

    // ------------------- بخش فراموشی رمز (کاملاً آفلاین) -------------------

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function checkEmailForReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'کاربری با این ایمیل یافت نشد.']);
        }

        if (!$user->security_question) {
            return back()->withErrors(['email' => 'برای این کاربر سوال امنیتی تعریف نشده است. لطفاً با پشتیبانی تماس بگیرید.']);
        }

        session(['reset_user_id' => $user->id]);

        return redirect()->route('password.security');
    }

    public function showSecurityQuestion()
    {
        $userId = session('reset_user_id');
        if (!$userId) return redirect()->route('password.request');

        $user = User::find($userId);
        if (!$user) return redirect()->route('password.request');

        return view('auth.security-question', compact('user'));
    }

    public function verifySecurityAnswer(Request $request)
    {
        $userId = session('reset_user_id');
        if (!$userId) return redirect()->route('password.request');

        $request->validate(['security_answer' => 'required|string']);
        $user = User::find($userId);

        if (Hash::check($request->security_answer, $user->security_answer)) {
            session(['reset_verified' => true]);
            return redirect()->route('password.reset');
        }

        return back()->withErrors(['security_answer' => 'پاسخ سوال امنیتی اشتباه است.']);
    }

    public function showResetPassword()
    {
        if (!session('reset_verified')) return redirect()->route('password.request');
        return view('auth.reset-password');
    }

    public function updatePassword(Request $request)
    {
        if (!session('reset_verified') || !session('reset_user_id')) {
            return redirect()->route('password.request');
        }

        $request->validate([
            'password' => 'required|min:6|confirmed',
        ]);

        $user = User::find(session('reset_user_id'));
        $user->password = Hash::make($request->password);
        $user->save();

        session()->forget(['reset_user_id', 'reset_verified']);

        return redirect()->route('login')->with('success', 'رمز عبور شما با موفقیت تغییر کرد. اکنون می‌توانید وارد شوید.');
    }
}