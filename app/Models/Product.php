<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'url',
        'title1',
        'cost1',
        'description1',
        'img1',
        'is_complete1',

        'title2',
        'cost2',
        'description2',
        'img2',
        'is_complete2',

        'similarity1',
        'similarity2',

        'hash1',
        'hash2',
    ];
}
