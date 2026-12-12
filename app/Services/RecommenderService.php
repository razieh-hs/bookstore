<?php

namespace App\Services;

use App\Models\Book;
use App\Models\UserBehavior;
use App\Models\UserExcludedBook;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class RecommenderService
{
    private const CACHE_KEY = 'recommender_model_v3';
    private const CACHE_TTL = 3600;

    private PersianTextProcessor $textProcessor;
    private TfIdfVectorizer $vectorizer;

    private array $bookVectors = [];
    private array $bookIds = [];
    private array $bookGenres = [];
    private array $bookAuthors = [];

    private const FIELD_WEIGHTS = [
        'title' => 2.0,
        'genre' => 3.0,
        'author' => 2.5,
        'desc' => 1.0,
        'desc_long' => 0.8,
        'publisher' => 0.5,
    ];

    public function __construct()
    {
        $this->textProcessor = new PersianTextProcessor();
        $this->vectorizer = new TfIdfVectorizer();
    }

    public function build(bool $force = false): void
    {
        if (!$force) {
            $cached = Cache::get(self::CACHE_KEY);
            if ($cached && isset($cached['bookVectors'])) {
                $this->bookVectors = $cached['bookVectors'];
                $this->bookIds = $cached['bookIds'];
                $this->bookGenres = $cached['bookGenres'];
                $this->bookAuthors = $cached['bookAuthors'];
                return;
            }
        }

        $books = Book::with('author')->get();
        $documents = [];

        foreach ($books as $book) {
            $tokens = [];
            foreach (self::FIELD_WEIGHTS as $field => $weight) {
                $value = match($field) {
                    'author' => $book->author->name ?? '',
                    default => (string) ($book->{$field} ?? ''),
                };
                $fieldTokens = $this->textProcessor->tokenizeWithWeights($value, $weight);
                $tokens = $this->vectorizer->addVectors($tokens, $fieldTokens);
            }
            $documents[$book->id] = $tokens;
            $this->bookGenres[$book->id] = $book->genre;
            $this->bookAuthors[$book->id] = $book->author_id;
        }

        $this->vectorizer->fit(array_values($documents));

        foreach ($documents as $bookId => $tokens) {
            $this->bookVectors[$bookId] = $this->vectorizer->transform($tokens);
        }
        $this->bookIds = array_keys($documents);

        Cache::put(self::CACHE_KEY, [
            'bookVectors' => $this->bookVectors,
            'bookIds' => $this->bookIds,
            'bookGenres' => $this->bookGenres,
            'bookAuthors' => $this->bookAuthors,
        ], self::CACHE_TTL);
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function getExcludedBookIds(int $userId): array
    {
        return UserExcludedBook::where('user_id', $userId)->pluck('book_id')->toArray();
    }

    public function getExcludedBooks(int $userId, int $limit = 8): array
    {
        $excludedIds = $this->getExcludedBookIds($userId);
        if (empty($excludedIds)) return [];

        return Book::with('author')
            ->whereIn('id', $excludedIds)
            ->take($limit)
            ->get()
            ->all();
    }

    public function recommendForUser(?int $userId, int $limit = 10): array
    {
        if (!$userId) return $this->coldStart($limit);

        $profile = $this->buildUserProfile($userId);
        if (empty($profile['vector'])) return $this->coldStart($limit);

        $excluded = $this->getExcludedBookIds($userId);

        $scores = [];
        foreach ($this->bookIds as $bookId) {
            if (in_array($bookId, $profile['interactedIds'])) continue;
            if (in_array($bookId, $excluded)) continue;
            $scores[$bookId] = $this->vectorizer->cosineSimilarity(
                $profile['vector'],
                $this->bookVectors[$bookId]
            );
        }

        arsort($scores);
        $topIds = array_slice(array_keys($scores), 0, $limit * 2);

        $candidates = Book::with('author')->whereIn('id', $topIds)->get()
            ->sortBy(fn($b) => array_search($b->id, $topIds))
            ->values();

        $diversified = $this->diversify($candidates, $limit);
        $sourceBooks = Book::with('author')->whereIn('id', $profile['sourceIds'])->get();

        return $diversified->map(function ($book) use ($scores, $sourceBooks) {
            return [
                'book' => $book,
                'score' => round(($scores[$book->id] ?? 0) * 100, 1),
                'reason' => $this->explain($book, $sourceBooks),
            ];
        })->all();
    }

    public function antiRecommendForUser(?int $userId, int $limit = 5): array
    {
        if (!$userId) return [];

        $profile = $this->buildUserProfile($userId);
        if (empty($profile['vector'])) return [];

        $excluded = $this->getExcludedBookIds($userId);

        $scores = [];
        foreach ($this->bookIds as $bookId) {
            if (in_array($bookId, $profile['interactedIds'])) continue;
            if (in_array($bookId, $excluded)) continue;
            $scores[$bookId] = $this->vectorizer->cosineSimilarity(
                $profile['vector'],
                $this->bookVectors[$bookId]
            );
        }

        asort($scores);
        $candidateIds = array_slice(array_keys($scores), 0, $limit * 10);

        $books = Book::with('author')
            ->whereIn('id', $candidateIds)
            ->where('rating', '>=', 4.0)
            ->where('reviews', '>=', 50)
            ->get();

        $books = $books->sortBy(fn($b) => $scores[$b->id] ?? 0)->values();

        $seenGenres = [];
        $result = collect();
        foreach ($books as $book) {
            if (isset($seenGenres[$book->genre])) continue;
            $seenGenres[$book->genre] = true;
            $result->push($book);
            if ($result->count() >= $limit) break;
        }

        return $result->map(function ($book) use ($scores) {
            return [
                'book' => $book,
                'difference' => round(100 - (($scores[$book->id] ?? 0) * 100), 1),
                'reason' => 'ژانر «' . $book->genre . '» — امتیاز ' . number_format($book->rating, 1) . ' از ' . number_format($book->reviews) . ' خواننده',
            ];
        })->all();
    }

    public function getLikedBooks(?int $userId, int $limit = 12): array
    {
        if (!$userId) return [];

        $excluded = $this->getExcludedBookIds($userId);

        // فقط خرید، علاقه‌مندی، یا نظر با امتیاز ۴ و ۵ (وزن مثبت) را در نظر می‌گیریم
        $rows = UserBehavior::where('user_id', $userId)
            ->whereNotNull('book_id')
            ->whereNotIn('book_id', $excluded)
            ->where(function ($query) {
                $query->whereIn('action', ['purchase', 'wishlist_add'])
                      ->orWhere(function ($q) {
                          $q->where('action', 'comment')->where('weight', '>', 0);
                      });
            })
            ->selectRaw('book_id, SUM(weight) as total_weight, MAX(created_at) as last_seen')
            ->groupBy('book_id')
            ->orderByDesc('last_seen')
            ->take($limit)
            ->get();

        if ($rows->isEmpty()) return [];

        $bookIds = $rows->pluck('book_id')->toArray();

        return Book::with('author')
            ->whereIn('id', $bookIds)
            ->get()
            ->sortBy(fn($b) => array_search($b->id, $bookIds))
            ->values()
            ->all();
    }

    public function recommendByTopGenres(?int $userId, int $limit = 5): array
    {
        if (!$userId) return [];

        $topGenres = $this->getTopGenres($userId, 3);
        if (empty($topGenres)) return [];

        $profile = $this->buildUserProfile($userId);
        $excluded = $this->getExcludedBookIds($userId);
        $interactedIds = $profile['interactedIds'] ?? [];

        $books = Book::with('author')
            ->whereIn('genre', $topGenres)
            ->whereNotIn('id', $interactedIds)
            ->whereNotIn('id', $excluded)
            ->orderBy('rating', 'desc')
            ->orderBy('reviews', 'desc')
            ->take($limit * 3)
            ->get();

        $seen = [];
        $result = collect();
        foreach ($books as $book) {
            if (isset($seen[$book->genre])) continue;
            $seen[$book->genre] = true;
            $result->push($book);
            if ($result->count() >= $limit) break;
        }

        if ($result->count() < $limit) {
            foreach ($books as $book) {
                if ($result->contains('id', $book->id)) continue;
                $result->push($book);
                if ($result->count() >= $limit) break;
            }
        }

        return $result->map(fn($book) => [
            'book' => $book,
            'genre' => $book->genre,
        ])->all();
    }

    public function similarToBook(string $bookId, int $limit = 4): Collection
    {
        if (!isset($this->bookVectors[$bookId])) return collect();

        $scores = [];
        foreach ($this->bookIds as $otherId) {
            if ($otherId === $bookId) continue;
            $scores[$otherId] = $this->vectorizer->cosineSimilarity(
                $this->bookVectors[$bookId],
                $this->bookVectors[$otherId]
            );
        }

        arsort($scores);
        $topIds = array_slice(array_keys($scores), 0, $limit);

        return Book::with('author')->whereIn('id', $topIds)->get()
            ->sortBy(fn($b) => array_search($b->id, $topIds))
            ->values();
    }

    public function hasHistory(?int $userId): bool
    {
        if (!$userId) return false;

        return UserBehavior::where('user_id', $userId)
            ->whereNotNull('book_id')
            ->selectRaw('book_id, SUM(weight) as total_weight')
            ->groupBy('book_id')
            ->havingRaw('SUM(weight) > 0')
            ->get()
            ->isNotEmpty();
    }

    public function getTopGenres(?int $userId, int $limit = 3): array
    {
        if (!$userId) return [];

        $excluded = $this->getExcludedBookIds($userId);

        $rows = UserBehavior::where('user_id', $userId)
            ->whereNotNull('book_id')
            ->whereNotIn('book_id', $excluded)
            ->selectRaw('book_id, SUM(weight) as total_weight')
            ->groupBy('book_id')
            ->havingRaw('SUM(weight) > 0')
            ->get();

        if ($rows->isEmpty()) return [];

        $bookIds = $rows->pluck('book_id')->toArray();

        return Book::whereIn('id', $bookIds)
            ->select('genre')
            ->get()
            ->groupBy('genre')
            ->sortByDesc(fn($g) => $g->count())
            ->take($limit)
            ->keys()
            ->toArray();
    }

    private function buildUserProfile(int $userId): array
    {
        $vector = [];
        $interactedIds = [];
        $sourceIds = [];
        $bookWeights = [];
        $excluded = $this->getExcludedBookIds($userId);

        $behaviors = UserBehavior::where('user_id', $userId)
            ->whereNotNull('book_id')
            ->get();

        foreach ($behaviors as $b) {
            if (!isset($this->bookVectors[$b->book_id])) continue;
            if (in_array($b->book_id, $excluded)) continue;
            $bookWeights[$b->book_id] = ($bookWeights[$b->book_id] ?? 0) + $b->weight;
        }

        foreach ($bookWeights as $bookId => $weight) {
            if ($weight <= 0) continue;
            $scaled = $this->vectorizer->scaleVector($this->bookVectors[$bookId], $weight);
            $vector = $this->vectorizer->addVectors($vector, $scaled);
            $interactedIds[] = $bookId;
            $sourceIds[] = $bookId;
        }

        return [
            'vector' => $this->vectorizer->l2Normalize($vector),
            'interactedIds' => array_unique($interactedIds),
            'sourceIds' => array_unique($sourceIds),
        ];
    }

    private function coldStart(int $limit): array
    {
        return Book::with('author')
            ->orderBy('reviews', 'desc')
            ->orderBy('rating', 'desc')
            ->take($limit)
            ->get()
            ->map(fn($book) => [
                'book' => $book,
                'score' => null,
                'reason' => 'محبوب‌ترین کتاب از نظر خوانندگان',
            ])
            ->all();
    }

    private function diversify(Collection $books, int $limit): Collection
    {
        $result = collect();
        $seen = [];

        foreach ($books as $book) {
            $key = $book->author_id . '|' . $book->genre;
            if (($seen[$key] ?? 0) >= 2) continue;
            $result->push($book);
            $seen[$key] = ($seen[$key] ?? 0) + 1;
            if ($result->count() >= $limit) break;
        }

        if ($result->count() < $limit) {
            foreach ($books as $book) {
                if ($result->contains('id', $book->id)) continue;
                $result->push($book);
                if ($result->count() >= $limit) break;
            }
        }

        return $result;
    }

    private function explain(Book $candidate, Collection $sourceBooks): string
    {
        $parts = [];

        $sameGenre = $sourceBooks->where('genre', $candidate->genre)->first();
        if ($sameGenre) $parts[] = "همان ژانر «{$sameGenre->title}»";

        $sameAuthor = $sourceBooks->where('author_id', $candidate->author_id)->first();
        if ($sameAuthor) {
            $authorName = $sameAuthor->author->name ?? $sameAuthor->author_id;
            $parts[] = "اثر دیگری از «{$authorName}»";
        }

        return empty($parts) ? 'مشابه سلیقه‌ی مطالعه‌ی شما' : 'مشابه ' . implode(' و ', $parts);
    }
}