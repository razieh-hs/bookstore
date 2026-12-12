@extends('layouts.app')
@section('title', 'قوانین و مقررات | کتابستان')

@section('content')
<div class="container section" style="max-width: 800px;">
    <div class="card-panel">
        <h1 style="font-family:var(--font-title);color:var(--mint);margin-bottom:24px">📜 قوانین و مقررات کتابستان</h1>
        
        <div style="line-height:2.2;color:var(--ink-soft);text-align:justify">
            <h3 style="color:var(--ink);margin-top:24px;margin-bottom:12px">۱. پذیرش قوانین</h3>
            <p>با ثبت‌نام و استفاده از خدمات فروشگاه آنلاین کتابستان، شما تمامی قوانین و مقررات این سایت را مطالعه کرده و می‌پذیرید.</p>

            <h3 style="color:var(--ink);margin-top:24px;margin-bottom:12px">۲. حریم خصوصی</h3>
            <p>کتابستان متعهد است اطلاعات شخصی کاربران (مانند نام، ایمیل و شماره تماس) را به هیچ وجه در اختیار شخص یا سازمان ثالثی قرار ندهد و از آن فقط برای بهبود فرآیند خرید استفاده کند.</p>

            <h3 style="color:var(--ink);margin-top:24px;margin-bottom:12px">۳. ثبت سفارش و پرداخت</h3>
            <p>سفارشات پس از ثبت توسط کاربر، توسط مدیریت سایت بررسی و تایید می‌شوند. پرداخت در این پروژه به صورت آزمایشی است و شامل هزینه واقعی نمی‌باشد.</p>

            <h3 style="color:var(--ink);margin-top:24px;margin-bottom:12px">۴. رویه مرجوعی</h3>
            <p>کاربران محترم تا ۷ روز پس از دریافت کتاب، در صورت عدم رضایت می‌توانند از طریق پنل کاربری خود (بخش سفارش‌ها) درخواست مرجوعی ثبت کنند. پس از تایید مدیریت، هزینه به حساب کاربر بازگردانده می‌شود.</p>

            <h3 style="color:var(--ink);margin-top:24px;margin-bottom:12px">۵. حق نشر و مالکیت معنوی</h3>
            <p>تمامی محتوا، تصاویر و کدهای این سایت متعلق به پروژه کتابستان است و هرگونه کپی‌برداری بدون اجازه، شرعاً و قانوناً ممنوع می‌باشد.</p>
            
            <div style="margin-top:40px;text-align:center">
                <a href="{{ url()->previous() }}" class="btn btn-primary">بازگشت به صفحه قبل</a>
            </div>
        </div>
    </div>
</div>
@endsection