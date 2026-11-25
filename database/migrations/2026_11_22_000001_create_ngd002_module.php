<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Sets up the ngd002 app end-to-end, self-contained:
 *  - apps registry row (so the super-admin switcher sees it)
 *  - app-admin login (ngd002@admin / ngd002@2026)
 *  - module tables: ngd002_frames_category, ngd002_frames
 *
 * Frame records keep their per-frame data (image, thumbnail, zip, paid, show/hide)
 * inside the JSON `frames` column, so no extra columns are needed for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ngd002_frames_category')) {
            Schema::create('ngd002_frames_category', function (Blueprint $table) {
                $table->id();
                $table->string('category_name')->unique();
                $table->string('category_image')->nullable();
                $table->tinyInteger('status')->default(1);      // 1 = on / show, 0 = off / hide
                $table->integer('sort_order')->default(0)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ngd002_frames')) {
            Schema::create('ngd002_frames', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id')->unique();
                $table->longText('frames');                     // JSON: [{image_path, thumbnail_path, zip_path, is_paid, status, frame_index}]
                $table->timestamps();

                $table->foreign('category_id')
                    ->references('id')->on('ngd002_frames_category')
                    ->onDelete('cascade');
            });
        }

        // Register the app so the super-admin switcher and public API recognise it.
        if (Schema::hasTable('apps') && ! DB::table('apps')->where('code', 'ngd002')->exists()) {
            DB::table('apps')->insert([
                'code' => 'ngd002', 'name' => 'NGD002', 'status' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // App-admin login for ngd002.
        if (Schema::hasTable('users') && ! DB::table('users')->where('email', 'ngd002@admin')->exists()) {
            DB::table('users')->insert([
                'name' => 'NGD002 Admin', 'email' => 'ngd002@admin',
                'password' => Hash::make('ngd002@2026'), 'app_code' => 'ngd002',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ngd002_frames');
        Schema::dropIfExists('ngd002_frames_category');

        if (Schema::hasTable('apps')) {
            DB::table('apps')->where('code', 'ngd002')->delete();
        }
        if (Schema::hasTable('users')) {
            DB::table('users')->where('email', 'ngd002@admin')->delete();
        }
    }
};
