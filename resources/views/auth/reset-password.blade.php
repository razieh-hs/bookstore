@extends('layouts.app')
@section('title', 'تغییر رمز عبور | کتابستان')

@section('content')
<div class="auth-page">
    <div class="auth-visual">
        <div class="auth-bg"></div>
        <div class="auth-visual-content">
            <div class="auth-logo">
                <span class="logo-icon">📚</span>
                <span class="logo-text">کتابستان</span>
            </div>
            <h1 class="auth-title">تعیین <span class="hl">رمز جدید</span></h1>
            <p class="auth-desc">یک رمز عبور قوی و جدید برای خودت انتخاب کن.</p>
        </div>
    </div>

    <div class="auth-form-wrap">
        <div class="auth-form">
            <div class="form-header">
                <div class="form-icon">🔒</div>
                <h2>تغییر رمز</h2>
                <p>رمز جدید خود را وارد کنید</p>
            </div>

            @if($errors->any())
                <div class="form-error">⚠️ {{ $errors->first() }}</div>
            @endif

            <form action="{{ route('password.update') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label>رمز عبور جدید</label>
                    <div class="input-icon">
                        <span class="ico">🔑</span>
                        <input type="password" name="password" placeholder="حداقل ۶ کاراکتر" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>تکرار رمز جدید</label>
                    <div class="input-icon">
                        <span class="ico">🔒</span>
                        <input type="password" name="password_confirmation" placeholder="رمز را دوباره وارد کنید" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg auth-btn">💾 ذخیره رمز جدید</button>
            </form>
        </div>
    </div>
</div>
@endsection