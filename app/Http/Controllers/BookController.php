<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Models\Book;
   


  
class BookController extends Controller
{
    /**
     * Display a listing of the resource.
     */


    public function index(Request $request)
    {
      $title = $request->input('title');
      $filter = $request->input('filter', '');
      
      $cacheKey = 'books:'. $filter . ':' . ($title ?? '');
      $books = Cache::remember($cacheKey, 3600, function () use ($filter, $title) {
         $query = match ($filter) {
             'popular_last_month' => Book::popularLastMonth(),
             'popular_last_6_months' => Book::popularLast6Months(),
             'highest_rated_last_month' => Book::highestRatedLastMonth(),
             'highest_rated_last_6_months' => Book::highestRatedLast6Months(),
             default => Book::withCount('reviews')->withAvg('reviews', 'rating')->latest(),
         };
         
         // Apply title filter if provided
         if ($title) {
             $query->title($title);
         }
         
         return $query->get();
      });
      
      return view('books.index', ['books' => $books]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
      
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id)
    {
          $cacheKey = 'book:' . $id;
          $book = Cache::remember(
            $cacheKey, 
            3600, 
            function () use ($id) {
              return Book::with([
                  'reviews'=>fn($query)=>$query->latest()])
                  ->withAverageRating()->withReviewsCount()->findOrFail($id);
          });
          return view('books.show', ['book' => $book]); 
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        
    }
}
