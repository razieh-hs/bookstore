@extends('layouts.app')
@section('title', 'فراموشی رمز عبور | کتابستان')

@section('content')
<div class="auth-page">
    <div class="auth-visual">
        <div class="auth-bg"></div>
        <div class="auth-visual-content">
            <div class="auth-logo">
                <span class="logo-icon">📚</span>
                <span class="logo-text">کتابستان</span>
            </div>
            <h1 class="auth-title">بازیابی <span class="hl">رمز عبور</span></h1>
            <p class="auth-desc">نگران نباش! ایمیلت رو وارد کن تا به سوال امنیتی بریم.</p>
        </div>
    </div>

    <div class="auth-form-wrap">
        <div class="auth-form">
            <div class="form-header">
                <div class="form-icon">🔑</div>
                <h2>فراموشی رمز</h2>
                <p>ایمیل خود را وارد کنید</p>
            </div>

            @if($errors->any())
                <div class="form-error">⚠️ {{ $errors->first() }}</div>
            @endif

            <form action="{{ route('password.email') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label>ایمیل</label>
                    <div class="input-icon">
                        <span class="ico">✉️</span>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="example@email.com" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg auth-btn">➡️ مرحله بعد</button>
                <div class="divider"><span>یا</span></div>
                <a href="{{ route('login') }}" class="btn btn-ghost btn-lg auth-btn">🔐 بازگشت به صفحه ورود</a>
            </form>
        </div>
    </div>
</div>
@endsection