<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NGD002 Collage Frame module — self-contained.
 *
 * A port of the AI-collage-maker "Frame" feature into ngd002, kept as a
 * SEPARATE module from the existing ngd002 Frames (ngd002_frames*). The
 * column names mirror the source exactly so the API variables and data
 * fields stay identical:
 *   - categories: name, image, is_active, row_order
 *   - frames:     frame_category_id + parallel JSON arrays
 *                 images / image_input_counts / image_types / frame_thumbnail,
 *                 plus row_order
 * One frame record per category (frame_category_id is unique).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ngd002_collage_frame_categories')) {
            Schema::create('ngd002_collage_frame_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('image')->nullable();
                $table->tinyInteger('is_active')->default(1);     // 1 = active, 0 = inactive
                $table->integer('row_order')->default(0)->index(); // higher = first (DESC)
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ngd002_collage_frames')) {
            Schema::create('ngd002_collage_frames', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('frame_category_id')->unique();
                $table->longText('images');               // JSON: ["a.webp", ...]
                $table->longText('image_input_counts');   // JSON: [1, 2, ...]
                $table->longText('image_types');          // JSON: ["free"|"pro", ...]
                $table->longText('frame_thumbnail');      // JSON: ["thumb.webp"|null, ...]
                $table->integer('row_order')->default(0)->index();
                $table->timestamps();

                $table->foreign('frame_category_id')
                    ->references('id')->on('ngd002_collage_frame_categories')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ngd002_collage_frames');
        Schema::dropIfExists('ngd002_collage_frame_categories');
    }
};
