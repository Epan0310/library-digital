<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $fillable = [
        'isbn',
        'title',
        'author',
        'publisher',
        'publish_year',
        'description',
        'category_id',
        'stock',
        'total_copies',
        'cover_path',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}