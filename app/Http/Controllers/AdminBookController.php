<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Book;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class AdminBookController extends Controller
{
    private function invalidateRecommender(): void
    {
        Cache::forget('recommender_model_v3');
    }

    public function index(Request $request)
    {
        $query = Book::with('author');
        if ($g = $request->get('genre')) {
            $query->where('genre', $g);
        }
        $books = $query->get();
        $genres = BookController::genres();
        $currentGenre = $g;
        return view('admin.books', compact('books', 'genres', 'currentGenre'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id' => 'required|string|unique:books,id',
            'title' => 'required|string',
            'author_id' => 'required|exists:authors,id',
            'genre' => 'required|string',
            'price' => 'required|integer',
            'old' => 'nullable|integer',
            'rating' => 'required|numeric',
            'reviews' => 'required|integer',
            'year' => 'required|integer',
            'pages' => 'required|integer',
            'publisher' => 'required|string',
            'desc' => 'required|string',
            'cover' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($request->hasFile('cover')) {
            $file = $request->file('cover');
            $filename = $data['id'] . '.jpg';
            $file->move(public_path('images/books'), $filename);
            $data['cover'] = '/images/books/' . $filename;
        } else {
            $data['cover'] = null;
        }

        Book::create($data);
        $this->invalidateRecommender();
        return back()->with('success', 'کتاب با موفقیت اضافه شد.');
    }

    public function update(Request $request, $id)
    {
        $book = Book::findOrFail($id);
        
        $data = $request->validate([
            'title' => 'required|string',
            'author_id' => 'required|exists:authors,id',
            'genre' => 'required|string',
            'price' => 'required|integer',
            'old' => 'nullable|integer',
            'rating' => 'required|numeric',
            'reviews' => 'required|integer',
            'year' => 'required|integer',
            'pages' => 'required|integer',
            'publisher' => 'required|string',
            'desc' => 'required|string',
            'cover' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($request->hasFile('cover')) {
            $file = $request->file('cover');
            $filename = $book->id . '.jpg';
            
            $oldPath = public_path('images/books/' . $book->id . '.jpg');
            if (File::exists($oldPath)) {
                File::delete($oldPath);
            }

            $file->move(public_path('images/books'), $filename);
            $data['cover'] = '/images/books/' . $filename;
        } else {
          
            unset($data['cover']);
        }

        $book->update($data);
        $this->invalidateRecommender();
        return back()->with('success', 'کتاب با موفقیت ویرایش شد.');
    }

    public function destroy($id)
    {
        Book::findOrFail($id)->delete();
        $this->invalidateRecommender();
        return back()->with('success', 'کتاب حذف شد.');
    }
}