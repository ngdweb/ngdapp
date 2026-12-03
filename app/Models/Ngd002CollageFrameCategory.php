<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ngd002CollageFrameCategory extends Model
{
    protected $table = 'ngd002_collage_frame_categories';

    protected $fillable = ['name', 'image', 'is_active', 'row_order'];

    public static function tableName(): string
    {
        return 'ngd002_collage_frame_categories';
    }

    public function frames(): HasMany
    {
        return $this->hasMany(Ngd002CollageFrame::class, 'frame_category_id');
    }
}
