@extends('layouts.app')
@section('title', 'پروفایل من | کتابستان')

@section('content')
<div class="container section">

    @if(session('success'))
        <div class="alert-success">✅ {{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="form-error" style="background:var(--coral-l);color:var(--coral-d);padding:14px 18px;border-radius:12px;margin-bottom:20px;font-weight:600;border-right:4px solid var(--coral)">
            ⚠️ {{ session('error') }}
        </div>
    @endif

    <div class="user-header">
        <div class="user-initial-big">{{ mb_substr($user->name, 0, 1) }}</div>
        <div class="user-header-info">
            <h2>{{ $user->name }}</h2>
            <p>{{ $user->email }} • عضویت از {{ $user->created_at ? $user->created_at->diffForHumans() : 'نامشخص' }}</p>
        </div>
        <div class="user-header-actions">
            <a href="{{ route('profile.edit') }}" class="btn btn-primary">✏️ ویرایش پروفایل</a>
            <form action="{{ route('logout') }}" method="POST" style="display:inline">
                @csrf
                <button type="submit" class="btn btn-warm">🚪 خروج</button>
            </form>
        </div>
    </div>

    <h2 class="section-title" style="margin-top:40px"><span class="dot"></span> 📊 خلاصه فعالیت‌ها</h2>
    <p class="section-sub" style="margin-bottom:20px">برای مشاهده جزئیات، روی هر بخش کلیک کنید.</p>

    <div class="dashboard-grid">
        <a href="{{ route('profile.orders') }}" class="stat-card" style="text-decoration:none; display:flex; flex-direction:column; align-items:flex-start; transition:0.3s" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
            <div class="ico mint">📚</div>
            <div class="n">{{ $purchasedCount }}</div>
            <div class="l" style="margin-bottom:16px">کتاب خریداری‌شده</div>
            <span style="margin-top:auto; font-size:0.85rem; color:var(--mint); font-weight:700">مشاهده سفارش‌ها ←</span>
        </a>

        <a href="{{ route('profile.comments') }}" class="stat-card" style="text-decoration:none; display:flex; flex-direction:column; align-items:flex-start; transition:0.3s" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
            <div class="ico sun">💬</div>
            <div class="n">{{ $commentsCount }}</div>
            <div class="l" style="margin-bottom:16px">نظر ثبت‌شده</div>
            <span style="margin-top:auto; font-size:0.85rem; color:var(--sun); font-weight:700">مدیریت نظرات ←</span>
        </a>

        <a href="{{ route('profile.returns') }}" class="stat-card" style="text-decoration:none; display:flex; flex-direction:column; align-items:flex-start; transition:0.3s" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
            <div class="ico coral">🔄</div>
            <div class="n">{{ $pendingReturns }}</div>
            <div class="l" style="margin-bottom:16px">مرجوعی در انتظار</div>
            <span style="margin-top:auto; font-size:0.85rem; color:var(--coral); font-weight:700">پیگیری مرجوعی‌ها ←</span>
        </a>

        <a href="{{ route('profile.messages') }}" class="stat-card" style="text-decoration:none; display:flex; flex-direction:column; align-items:flex-start; transition:0.3s" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
            <div class="ico grape">📩</div>
            <div class="n">{{ $unreadReplies }}</div>
            <div class="l" style="margin-bottom:16px">پیام پاسخ‌داده‌شده</div>
            <span style="margin-top:auto; font-size:0.85rem; color:var(--grape); font-weight:700">مشاهده پیام‌ها ←</span>
        </a>

        <a href="{{ route('profile.wishlist') }}" class="stat-card" style="text-decoration:none; display:flex; flex-direction:column; align-items:flex-start; transition:0.3s" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
            <div class="ico" style="background:var(--coral-l); color:var(--coral-d);">❤️</div>
            <div class="n">{{ $wishlistCount ?? 0 }}</div>
            <div class="l" style="margin-bottom:16px">کتاب در علاقه‌مندی‌ها</div>
            <span style="margin-top:auto; font-size:0.85rem; color:var(--coral-d); font-weight:700">مشاهده علاقه‌مندی‌ها ←</span>
        </a>
    </div>

</div>
@endsection