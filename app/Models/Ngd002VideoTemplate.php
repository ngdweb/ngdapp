<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ngd002VideoTemplate extends Model
{
    protected $table = 'ngd002_video_templates';

    protected $fillable = [
        'category_id',
        'zip',
        'thumbnail',
        'paid',
        'preview_video',
        'row_order',
    ];

    protected $casts = [
        'paid'      => 'integer',
        'row_order' => 'integer',
    ];

    public static function tableName(): string
    {
        return 'ngd002_video_templates';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Ngd002VideoTemplateCategory::class, 'category_id');
    }
}
