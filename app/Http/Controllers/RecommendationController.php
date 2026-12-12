<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\RecommenderService;

class RecommendationController extends Controller
{
    public function index()
    {
        $recommender = new RecommenderService();
        $recommender->build();

        $userId = auth()->id();
        $hasHistory = $recommender->hasHistory($userId);

        if ($hasHistory) {
            $likedBooks = $recommender->getLikedBooks($userId, 8);
            $recommendations = $recommender->recommendForUser($userId, 10);
            $genreRecommendations = $recommender->recommendByTopGenres($userId, 5);
            $antiRecommendations = $recommender->antiRecommendForUser($userId, 5);
            $excludedBooks = $recommender->getExcludedBooks($userId, 8);
            $topGenres = $recommender->getTopGenres($userId, 3);
        } else {
            $likedBooks = [];
            $recommendations = [];
            $genreRecommendations = [];
            $antiRecommendations = [];
            $excludedBooks = [];
            $topGenres = [];
        }

        $popular = Book::with('author')->orderBy('reviews', 'desc')->take(8)->get();
        $allBooksCount = Book::count();

        return view('recommendations', compact(
            'likedBooks', 'recommendations', 'genreRecommendations',
            'antiRecommendations', 'excludedBooks', 'popular',
            'allBooksCount', 'hasHistory', 'topGenres'
        ));
    }
}