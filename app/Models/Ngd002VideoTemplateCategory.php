<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ngd002VideoTemplateCategory extends Model
{
    protected $table = 'ngd002_video_template_categories';

    protected $fillable = ['name', 'image', 'is_active', 'row_order'];

    protected $casts = [
        'is_active' => 'integer',
        'row_order' => 'integer',
    ];

    public static function tableName(): string
    {
        return 'ngd002_video_template_categories';
    }

    public function templates(): HasMany
    {
        return $this->hasMany(Ngd002VideoTemplate::class, 'category_id');
    }
}
