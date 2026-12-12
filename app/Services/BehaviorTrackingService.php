<?php

namespace App\Services;

use App\Models\UserBehavior;

class BehaviorTrackingService
{
    public const WEIGHTS = [
        'view' => 0.5,
        'search' => 0.3,
        'cart_add' => 1.5,
        'cart_remove' => -1.5,
        'wishlist_add' => 1.0,
        'wishlist_remove' => -1.0, 
        'purchase' => 3.0,
        'comment' => 2.0,
    ];

    public function track(string $action, ?string $bookId = null, array $metadata = [], ?int $userId = null): void
    {
        $userId = $userId ?? auth()->id();
        if (!$userId) return;
        if (!isset(self::WEIGHTS[$action])) return;

        if ($action === 'view' && $bookId) {
            $recent = UserBehavior::where('user_id', $userId)
                ->where('book_id', $bookId)
                ->where('action', 'view')
                ->where('created_at', '>=', now()->subHours(2))
                ->exists();
            if ($recent) return;
        }

        UserBehavior::create([
            'user_id' => $userId,
            'book_id' => $bookId,
            'action' => $action,
            'weight' => self::WEIGHTS[$action],
            'metadata' => empty($metadata) ? null : $metadata,
        ]);
    }

    public function trackPurchase(int $userId, array $items, ?string $orderCode = null): void
    {
        foreach ($items as $item) {
            UserBehavior::create([
                'user_id' => $userId,
                'book_id' => $item['book_id'] ?? null,
                'action' => 'purchase',
                'weight' => self::WEIGHTS['purchase'] * max(1, (int) ($item['quantity'] ?? 1)),
                'metadata' => $orderCode ? ['order_code' => $orderCode] : null,
            ]);
        }
    }

    public function trackComment(int $userId, string $bookId, int $rating): void
    {
        $rating = max(1, min(5, $rating));
        $multiplier = $rating - 3;
        $weight = self::WEIGHTS['comment'] * $multiplier;

        UserBehavior::create([
            'user_id' => $userId,
            'book_id' => $bookId,
            'action' => 'comment',
            'weight' => $weight,
            'metadata' => ['rating' => $rating],
        ]);
    }
}