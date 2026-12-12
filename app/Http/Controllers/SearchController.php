<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Author;
use App\Services\BehaviorTrackingService;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->get('q', ''));

        $directBooks = collect();
        $relatedBooks = collect();
        $authors = collect();

        if ($q !== '') {
            $allBooks = Book::with('author')
                ->where(function ($sub) use ($q) {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('desc', 'like', "%{$q}%")
                        ->orWhere('desc_long', 'like', "%{$q}%")
                        ->orWhere('genre', 'like', "%{$q}%")
                        ->orWhere('publisher', 'like', "%{$q}%")
                        ->orWhereHas('author', fn($a) => $a->where('name', 'like', "%{$q}%"));
                })
                ->get();

            // تفکیک کتاب‌ها به مستقیم و مرتبط
            foreach ($allBooks as $book) {
                $isDirect = mb_strpos($book->title, $q) !== false || 
                            mb_strpos($book->author->name ?? '', $q) !== false;
                
                if ($isDirect) {
                    $directBooks->push($book);
                } else {
                    $relatedBooks->push($book);
                }
            }

            $authors = Author::where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('full_name', 'like', "%{$q}%")
                    ->orWhere('pen_name', 'like', "%{$q}%")
                    ->orWhere('role', 'like', "%{$q}%")
                    ->orWhere('nationality', 'like', "%{$q}%")
                    ->orWhere('born_city', 'like', "%{$q}%")
                    ->orWhere('died_city', 'like', "%{$q}%");
            })
            ->orderBy('works', 'desc')
            ->get();

            if (auth()->check()) {
                (new BehaviorTrackingService())->track('search', null, ['q' => $q]);
            }
        }

        return view('search', compact('q', 'directBooks', 'relatedBooks', 'authors'));
    }
}