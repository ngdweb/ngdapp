<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NGD002 Greetings module — self-contained.
 *
 * A flat gallery of greeting images (webp only). One row per image, so bulk
 * add, per-image replace/edit, show/hide and drag-reorder are all natural.
 * `sort_index` drives the order: the highest value is shown first, so the
 * last added / last edited image comes first (and the public API mirrors it).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ngd002_greetings')) {
            Schema::create('ngd002_greetings', function (Blueprint $table) {
                $table->id();
                $table->string('image_path');                 // webp filename under upload/ngd002/greeting
                $table->tinyInteger('status')->default(1);     // 1 = show, 0 = hide
                $table->integer('sort_index')->default(0)->index(); // higher = shown first
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ngd002_greetings');
    }
};
