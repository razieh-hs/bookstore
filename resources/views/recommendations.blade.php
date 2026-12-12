@extends('layouts.app')
@section('title', 'پیشنهاد هوشمند | کتابستان')

@section('content')
<div class="container section">

    <div class="reco-banner" style="margin-bottom:40px">
        <div class="inner">
            <div>
                <h2>🤖 سیستم توصیه‌گر یادگیری ماشین</h2>
                @if($hasHistory)
                    <p>با تحلیل همه‌ی رفتارهای شما، کتاب‌هایی رو پیدا کردیم که بیشترین شباهت رو به سلیقه‌ی شما دارن.</p>
                    <div class="reco-chips">
                        <span class="reco-chip"><span class="dot"></span>TF-IDF + Cosine Similarity</span>
                        <span class="reco-chip"><span class="dot"></span>Content-Based Filtering</span>
                        <span class="reco-chip"><span class="dot"></span>تحلیل {{ $allBooksCount }} کتاب</span>
                    </div>
                @else
                    <p>به کتابستان خوش آمدید! 👋<br>شما هنوز کتابی نخریده‌اید یا نظری ثبت نکرده‌اید. با خرید کتاب یا ثبت نظر، سیستم هوشمند ما سلیقه‌ی شما را یاد می‌گیرد و کتاب‌های منحصر‌به‌فردی را پیشنهاد می‌دهد.<br>فعلاً می‌توانید کتاب‌های محبوب و پرفروش را مشاهده کنید.</p>
                    <div class="reco-chips">
                        <span class="reco-chip"><span class="dot"></span>در انتظار تعامل شما</span>
                        <span class="reco-chip"><span class="dot"></span>آماده‌ی یادگیری سلیقه شما</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($hasHistory)
        
        @if(count($likedBooks ?? []) > 0)
            <h2 class="section-title" style="margin-bottom:8px">
                <span class="dot"></span>
                📚 کتاب‌هایی که دوست داشتی و انتخاب کردی
            </h2>
            <p class="section-sub" style="margin-bottom:24px">
                کتاب‌هایی که خریدید، ۴ یا ۵ ستاره دادید، یا به علاقه‌مندی‌هاتون اضافه کردید. اگه کتابی رو دیگه دوست ندارید، روی ✕ بزنید تا از سلیقه‌تون حذف بشه.
            </p>

            <div class="reco-grid">
                @foreach($likedBooks as $book)
                    <div class="reco-card" style="position:relative">
                        <button onclick="excludeBook('{{ $book->id }}', false)" class="exclude-btn" title="دوست ندارم">✕</button>
                        @include('partials.book-card-list', ['books' => [$book]])
                    </div>
                @endforeach
            </div>
        @endif

        @if(count($recommendations ?? []) > 0)
            <h2 class="section-title" style="margin:60px 0 8px">
                <span class="dot"></span>
                ✨ پس ممکنه اینا رو دوست داشته باشی
            </h2>
            <p class="section-sub" style="margin-bottom:24px">
                بر اساس تحلیل کتاب‌هایی که دوست داشتی، اینا بهترین گزینه‌های بعدی هستن.
            </p>

            <div class="reco-grid">
                @foreach($recommendations as $item)
                    <div class="reco-card">
                        @include('partials.book-card-list', ['books' => [$item['book']]])
                        <div class="reco-reason">
                            @if(!is_null($item['score']))
                                <span class="reco-score">🎯 شباهت: {{ $item['score'] }}%</span>
                            @endif
                            <span class="reco-explain">💡 {{ $item['reason'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if(count($genreRecommendations ?? []) > 0)
            <h2 class="section-title" style="margin:60px 0 8px">
                <span class="dot" style="background:var(--grad-cool);box-shadow:0 0 12px rgba(79,70,229,.5)"></span>
                🎯 بر اساس ژانرهای محبوبت
            </h2>

            @if(!empty($topGenres))
                <p class="section-sub" style="margin-bottom:24px">
                    ژانرهای محبوب شما:
                    @foreach($topGenres as $g)
                        <span style="display:inline-block;background:var(--mint-l);color:var(--mint-d);padding:4px 14px;border-radius:999px;font-size:.85rem;font-weight:700;margin:4px">{{ $g }}</span>
                    @endforeach
                </p>
            @endif

            <div class="reco-grid">
                @foreach($genreRecommendations as $item)
                    <div class="reco-card">
                        @include('partials.book-card-list', ['books' => [$item['book']]])
                        <div class="reco-reason" style="background:var(--sky-l);border-color:var(--sky)">
                            <span class="reco-score" style="color:#0369a1">📖 ژانر: {{ $item['genre'] }}</span>
                            <span class="reco-explain">💡 از ژانرهای محبوب شما</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if(count($antiRecommendations ?? []) > 0)
            <h2 class="section-title" style="margin:60px 0 8px">
                <span class="dot" style="background:var(--grad-warm);box-shadow:0 0 12px rgba(244,63,94,.5)"></span>
                🌶️ ممکنه اینا رو هم دوست نداشته باشی
            </h2>
            <p class="section-sub" style="margin-bottom:24px;max-width:800px;line-height:1.9">
                این کتاب‌ها از نظر الگوریتم، دورترین فاصله را با سلیقه‌ی فعلی شما دارند — اما کیفیت بالایی دارند و ممکن است شما را شگفت‌زده کنند. گاهی بهترین کتاب‌ها، همان‌هایی هستند که انتظارشان را ندارید.
            </p>

            <div class="reco-grid">
                @foreach($antiRecommendations as $item)
                    <div class="reco-card">
                        @include('partials.book-card-list', ['books' => [$item['book']]])
                        <div class="reco-reason" style="background:var(--coral-l);border-color:var(--coral)">
                            <span class="reco-score" style="color:var(--coral-d)">
                                🌶️ {{ $item['difference'] }}% دورتر از سلیقه‌ی شما
                            </span>
                            <span class="reco-explain">💡 {{ $item['reason'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if(count($excludedBooks ?? []) > 0)
            <h2 class="section-title" style="margin:60px 0 8px">
                <span class="dot" style="background:linear-gradient(135deg,#64748b,#0f172a);box-shadow:0 0 12px rgba(100,116,139,.5)"></span>
                🚫 کتاب‌هایی که حذف کردی
            </h2>
            <p class="section-sub" style="margin-bottom:24px">
                کتاب‌هایی که از سلیقه‌تون حذف کردید. اگه دوباره دوستشون داشتید، روی ↺ بزنید تا برگردن.
            </p>

            <div class="reco-grid">
                @foreach($excludedBooks as $book)
                    <div class="reco-card" style="position:relative;opacity:.85">
                        <button onclick="excludeBook('{{ $book->id }}', true)" class="exclude-btn" style="background:var(--mint)" title="برگردون">↺</button>
                        @include('partials.book-card-list', ['books' => [$book]])
                    </div>
                @endforeach
            </div>
        @endif

    @endif

    <h2 class="section-title" style="{{ $hasHistory ? 'margin:60px 0 20px' : 'margin:0 0 20px' }}">
        <span class="dot"></span> 🔥 محبوب‌ترین‌ها
    </h2>
    <div class="book-grid">
        @include('partials.book-card-list', ['books' => $popular ?? []])
    </div>

</div>
@endsection

@push('styles')
<style>
.reco-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:24px}
.reco-card{display:flex;flex-direction:column}
.reco-reason{background:var(--mint-l);border:1px solid var(--mint);border-radius:12px;padding:12px 14px;margin-top:12px;display:flex;flex-direction:column;gap:6px}
.reco-score{font-size:.8rem;font-weight:700;color:var(--mint-d)}
.reco-explain{font-size:.82rem;color:var(--ink-soft);line-height:1.6}
.exclude-btn{position:absolute;top:10px;left:10px;width:34px;height:34px;border-radius:50%;background:var(--coral);color:#fff;border:none;cursor:pointer;font-size:1rem;font-weight:700;z-index:10;display:grid;place-items:center;box-shadow:0 4px 12px rgba(244,63,94,.4);transition:.2s}
.exclude-btn:hover{background:var(--coral-d);transform:scale(1.1)}
@media(max-width:640px){.reco-grid{grid-template-columns:repeat(auto-fill,minmax(160px,1fr))}}
</style>
@endpush