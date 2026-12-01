<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IngestionReview extends Model
{
    protected $table = 'ingestion_reviews';
    protected $casts = ['output' => 'array']; 
}
