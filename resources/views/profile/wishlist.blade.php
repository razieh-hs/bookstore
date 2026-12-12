@extends('layouts.app')

@section('title', 'علاقه‌مندی‌های من | کتابستان')

@section('content')
<div class="container" style="margin-top: 50px; margin-bottom: 80px;">
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid var(--mint-l); padding-bottom: 15px;">
        <h2 style="font-family: var(--font-title); color: var(--navy); font-size: 1.8rem;">
            ❤️ کتاب‌های مورد علاقه من
        </h2>
        <a href="{{ route('profile.index') }}" class="btn btn-ghost" style="border-radius: 50px;">
            🔙 بازگشت به پروفایل
        </a>
    </div>

    @if($books->isEmpty())
        <div style="text-align: center; padding: 60px 20px; background: var(--bg-soft); border-radius: 20px; box-shadow: var(--shadow-sm);">
            <div style="font-size: 4rem; margin-bottom: 20px;">💔</div>
            <h3 style="color: var(--navy); margin-bottom: 10px;">لیست علاقه‌مندی‌های شما خالی است</h3>
            <p style="color: var(--text-muted); margin-bottom: 25px;">هنوز هیچ کتابی را به لیست علاقه‌مندی‌های خود اضافه نکرده‌اید.</p>
            <a href="{{ route('books.index') }}" class="btn btn-primary btn-lg" style="border-radius: 50px;">مشاهده همه کتاب‌ها</a>
        </div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 25px;">
            @foreach($books as $book)
                <div class="book-card" style="background: #fff; border-radius: 15px; padding: 15px; box-shadow: var(--shadow-sm); text-align: center; transition: transform 0.3s ease; position: relative;">
                    
                    <button onclick="removeFromWishlist('{{ $book->id }}')" style="position: absolute; top: 25px; left: 25px; background: rgba(255,255,255,0.9); border: none; border-radius: 50%; width: 35px; height: 35px; cursor: pointer; box-shadow: 0 2px 5px rgba(0,0,0,0.2); z-index: 10; display: flex; align-items: center; justify-content: center;" title="حذف از علاقه‌مندی‌ها">
                        🗑️
                    </button>

                    <a href="{{ route('books.show', $book->id) }}" style="text-decoration: none; color: inherit;">
                        
                        @if($book->cover)
                            <img src="{{ $book->cover }}" alt="{{ $book->title }}" style="width: 100%; height: 250px; object-fit: cover; border-radius: 10px; margin-bottom: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                        @else
                            <div style="width: 100%; height: 250px; background: var(--grad-fresh); border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-bottom: 15px; color: white; font-weight: bold; font-size: 1.2rem; padding: 10px;">
                                {{ mb_substr($book->title, 0, 15) }}...
                            </div>
                        @endif

                        <h4 style="margin-bottom: 8px; font-family: var(--font-title); color: var(--navy); font-size: 1.1rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $book->title }}</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 15px;">{{ $book->author->name ?? 'ناشناس' }}</p>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-color); padding-top: 15px;">
                            <span style="color: var(--mint-d); font-weight: bold; font-family: var(--font-title);">
                                {{ number_format($book->price) }} <small>تومان</small>
                            </span>
                            <span style="font-size: 1.2rem;">❤️</span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endif

</div>

<script>
    function removeFromWishlist(bookId) {
        if (!confirm('این کتاب از علاقه‌مندی‌ها حذف شود؟')) return;
        
        let token = document.querySelector('meta[name="csrf-token"]');
        let csrfToken = token ? token.getAttribute('content') : '{{ csrf_token() }}';
        
        fetch('/track-behavior', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ action: 'wishlist_remove', book_id: bookId })
        }).then(res => {
            if(res.ok) {
                let w = JSON.parse(localStorage.getItem('wish') || '[]');
                w = w.filter(id => id !== bookId);
                localStorage.setItem('wish', JSON.stringify(w));
                location.reload();
            } else {
                alert('خطا در حذف کتاب، لطفاً دوباره تلاش کنید.');
            }
        }).catch(err => {
            console.error(err);
            alert('خطای شبکه در برقراری ارتباط با سرور');
        });
    }
</script>
@endsection