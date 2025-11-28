<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Review extends Model
{
    use HasFactory;
    
    protected $fillable = ['review', 'rating', 'book_id'];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
    
    protected static function booted()
    {
        static::updated(function (Review $review) {
         Cache::forget('book:' . $review->book_id);
        });

          static::deleted(function (Review $review) {
         Cache::forget('book:' . $review->book_id);
        });
        static::created(function (Review $review) {
            Cache::forget('book:' . $review->book_id);
           });
    }
}
