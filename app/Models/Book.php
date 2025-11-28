<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;

class Book extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'author'];


    public function reviews()
    {
        return $this->hasMany(Review::class);
    }


    public function scopeTitle($query, $title)
    {
        return $query->where('title', 'like', '%'.$title.'%');
    }


public function scopeWithReviewsCount(Builder $query, $from = null, $to = null): Builder
{
    return $query->withCount([
        'reviews' => fn(Builder $q) => $this->dataRange($q, $from, $to)
    ]);
}

public function scopeWithAverageRating ($q, $from = null, $to = null): Builder
{
    return $q->withAvg([
        'reviews' => fn(Builder $q) => $this->dataRange($q, $from, $to)
    ], 'rating');
}


    public function scopePopular(Builder $query, $from = null, $to = null): Builder
    {
        return $query->withReviewsCount($from, $to)
            ->orderBy('reviews_count', 'desc');
    }


    public function scopeHighestRating(Builder $query, $from = null, $to = null): Builder
    {
        return $query
            ->withAvg(['reviews' => fn (Builder $q) => $this->dataRange($q, $from, $to)], 
            'rating')->orderBy('reviews_avg_rating', 'desc');
    }
    

    public function scopeMinRating(Builder $query, $rating): Builder
    {
        return $query->withAvg(['reviews' => fn (Builder $q) => $q->where('rating', '>=',
         $rating)], 'rating')->orderBy('reviews_avg_rating', 'desc');
    }


    public function scopeMinReviews(Builder $query, $minCount): Builder
    {
        return $query->having('reviews_count', '>=', $minCount);
    }


    private function dataRange(Builder $query, $from = null, $to = null): Builder
    {
        if ($from && !$to) {
            $query->where('created_at', '>=', $from);
        } elseif (!$from && $to) {
            $query->where('created_at', '<=', $to);
        } elseif ($from && $to) {
            $query->whereBetween('created_at', [$from, $to]);
        }

        return $query;
    }


    public function scopePopularLastMonth(Builder $query): Builder
    {
        return $query->popular(now()->subMonth(), now())
        ->highestRating(now()->subMonth(), now())
        ->minReviews(2);
    }



    public function scopePopularLast6Months(Builder $query): Builder
    {
        return $query->popular(now()->subMonths(6), now())
        ->highestRating(now()->subMonths(6), now())
        ->minReviews(5);
    }


    public function scopeHighestRatedLastMonth(Builder $query): Builder
    {
        return $query->highestRating(now()->subMonth(), now())
        ->popular(now()->subMonth(), now())
        ->minReviews(2);
    }


    public function scopeHighestRatedLast6Months(Builder $query): Builder
    {
        return $query->highestRating(now()->subMonths(6), now())
        ->popular(now()->subMonths(6), now())
        ->minReviews(5);
    }
    protected static function booted()
    {
        static::updated(function (Book $book) {
         Cache::forget('book:' . $book->id);
        });

          static::deleted(function (Book $book) {
         Cache::forget('book:' . $book->id);
        });
}}