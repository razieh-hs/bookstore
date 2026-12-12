<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\BehaviorTrackingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function index()
    {
        $books = Book::with('author')->get();
        return view('cart.index', ['books' => $books]);
    }

    public function checkout()
    {
        $books = Book::with('author')->get();
        return view('cart.checkout', ['books' => $books]);
    }

    public function pay(Request $request)
    {
        $request->validate([
            'cart_data' => 'required|string',
            'province' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:20',
        ]);

        $cart = json_decode($request->input('cart_data'), true);

        if (!is_array($cart) || count($cart) === 0) {
            return redirect()->route('cart.index')->with('error', 'سبد خرید شما خالی است.');
        }

        $booksData = Book::with('author')->get()->keyBy('id');
        $itemsToCreate = [];
        $subtotal = 0;

        foreach ($cart as $item) {
            if (!is_array($item) || empty($item['id'])) continue;
            $book = $booksData->get($item['id']);
            if (!$book) continue;

            $qty = max(1, (int) ($item['qty'] ?? 1));
            $subtotal += $book->price * $qty;
            $itemsToCreate[] = [
                'book_id' => $book->id,
                'title' => $book->title,
                'author' => $book->author->name ?? 'ناشناس',
                'price' => $book->price,
                'quantity' => $qty,
                'cover' => $book->cover,
            ];
        }

        if ($subtotal === 0) {
            return redirect()->route('cart.index')->with('error', 'کتاب‌های سبد خرید یافت نشدند.');
        }

        $shipping = 45000;
        $totalPrice = $subtotal + $shipping;
        $province = (string) $request->input('province', '');
        $city = (string) $request->input('city', '');
        $addressLine = (string) $request->input('address', '');
        $fullAddress = trim(implode('، ', array_filter([$province, $city, $addressLine])));
        if ($fullAddress === '') $fullAddress = 'آدرس ثبت نشده';

        $phone = $request->input('phone');
        if (empty($phone)) $phone = 'شماره ثبت نشده';

        $order = DB::transaction(function () use ($itemsToCreate, $totalPrice, $fullAddress, $phone) {
            $orderCode = $this->generateOrderCode();
            $order = Order::create([
                'user_id' => Auth::id(),
                'order_code' => $orderCode,
                'total_price' => $totalPrice,
                'status' => 'pending',
                'address' => $fullAddress,
                'phone' => $phone,
            ]);

            foreach ($itemsToCreate as $item) {
                $item['order_id'] = $order->id;
                OrderItem::create($item);
            }
            return $order;
        });

        (new BehaviorTrackingService())->trackPurchase(Auth::id(), $itemsToCreate, $order->order_code);

        return redirect()->route('cart.success', ['code' => $order->order_code]);
    }

    private function generateOrderCode(): string
    {
        for ($i = 0; $i < 5; $i++) {
            $code = 'KB-' . date('Ymd') . '-' . Str::upper(Str::random(6));
            if (!Order::where('order_code', $code)->exists()) {
                return $code;
            }
        }
        return 'KB-' . date('Ymd') . '-' . Str::upper(Str::random(12));
    }

    public function success($code)
    {
        return view('cart.success', ['code' => $code]);
    }
}