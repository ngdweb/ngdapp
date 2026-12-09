<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NGD002 Video Template module — self-contained.
 *
 * Two tables, kept isolated from every other ngd002 module:
 *   - categories: name, image, is_active, row_order
 *   - templates:  category_id + zip, thumbnail, paid, preview_video, row_order
 *
 * A category has many video templates (flat: one row per template). Templates
 * are ordered by row_order DESC so the last added / last edited shows first.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ngd002_video_template_categories')) {
            Schema::create('ngd002_video_template_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('image')->nullable();
                $table->tinyInteger('is_active')->default(1);      // 1 = active, 0 = inactive
                $table->integer('row_order')->default(0)->index(); // higher = first (DESC)
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ngd002_video_templates')) {
            Schema::create('ngd002_video_templates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id');
                $table->string('zip')->nullable();            // stored .zip filename
                $table->string('thumbnail')->nullable();      // stored thumbnail image filename
                $table->tinyInteger('paid')->default(0);      // 0 = free, 1 = paid
                $table->string('preview_video')->nullable();  // stored preview video filename
                $table->integer('row_order')->default(0)->index(); // higher = first (DESC)
                $table->timestamps();

                $table->foreign('category_id')
                    ->references('id')->on('ngd002_video_template_categories')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ngd002_video_templates');
        Schema::dropIfExists('ngd002_video_template_categories');
    }
};
