<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ngd002CollageFrame extends Model
{
    protected $table = 'ngd002_collage_frames';

    protected $fillable = [
        'frame_category_id',
        'images',
        'image_input_counts',
        'image_types',
        'frame_thumbnail',
        'row_order',
    ];

    protected $casts = [
        'images'             => 'array',
        'image_input_counts' => 'array',
        'image_types'        => 'array',
        'frame_thumbnail'    => 'array',
    ];

    public static function tableName(): string
    {
        return 'ngd002_collage_frames';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Ngd002CollageFrameCategory::class, 'frame_category_id');
    }
}
