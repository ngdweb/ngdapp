<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ngd002Frame extends Model
{
    protected $table = 'ngd002_frames';

    protected $fillable = ['category_id', 'frames'];

    protected $casts = [
        'frames' => 'array', // JSON <-> PHP array
    ];

    public static function tableName(): string
    {
        return 'ngd002_frames';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Ngd002FrameCategory::class, 'category_id');
    }
}
