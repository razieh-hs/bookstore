@extends('layouts.app')
@section('title', 'سوال امنیتی | کتابستان')

@section('content')
<div class="auth-page">
    <div class="auth-visual">
        <div class="auth-bg"></div>
        <div class="auth-visual-content">
            <div class="auth-logo">
                <span class="logo-icon">📚</span>
                <span class="logo-text">کتابستان</span>
            </div>
            <h1 class="auth-title">تایید <span class="hl">هویت</span></h1>
            <p class="auth-desc">برای تغییر رمز، به سوال امنیتی زیر پاسخ دهید.</p>
        </div>
    </div>

    <div class="auth-form-wrap">
        <div class="auth-form">
            <div class="form-header">
                <div class="form-icon">🛡️</div>
                <h2>سوال امنیتی</h2>
            </div>

            @if($errors->any())
                <div class="form-error">⚠️ {{ $errors->first() }}</div>
            @endif

            <form action="{{ route('password.verify') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label style="color:var(--coral)">{{ $user->security_question }}</label>
                    <div class="input-icon">
                        <span class="ico">🔐</span>
                        <input type="text" name="security_answer" placeholder="پاسخ خود را وارد کنید" required autofocus>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg auth-btn">✅ تایید پاسخ</button>
            </form>
        </div>
    </div>
</div>
@endsection