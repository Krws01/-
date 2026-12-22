<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRating extends Model
{
    protected $fillable = ['event_id', 'user_id', 'rated_by', 'score', 'comment'];

    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function rater(): BelongsTo { return $this->belongsTo(User::class, 'rated_by'); }
}
