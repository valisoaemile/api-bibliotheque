<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $fillable = [
        'title',
        'isbn',
        'year',
        'copies',
        'author_id',
        'summary',
    ];

    public function author()
    {
        return $this->belongsTo(Author::class);
    }
}