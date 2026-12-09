<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ngd002VideoTemplateCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * NGD002 Video Template API — Bearer-token protected, served under the ngd002 base:
 *   GET  /api/ngd002/v1/getVideoCategory
 *   POST /api/ngd002/v1/getVideoTemplatesByCategoryId   body: { category_id }
 */
class Ngd002VideoTemplateApiController extends Controller
{
    /** Relative path (under /upload) for a stored category/template file. */
    private function rel(string $categoryName, string $sub, string $file): string
    {
        return 'ngd002/video-template/' . rawurlencode($categoryName) . '/' . $sub . '/' . rawurlencode($file);
    }

    /** One template's public shape (paid flag + thumbnail / zip / preview_video URLs). */
    private function mapTemplate($category, $t, string $full_url): array
    {
        $thumb   = $t->thumbnail ? $this->rel($category->name, 'thumbnail', $t->thumbnail) : null;
        $zip     = $t->zip ? $this->rel($category->name, 'zip', $t->zip) : null;
        $preview = $t->preview_video ? $this->rel($category->name, 'preview_video', $t->preview_video) : null;

        return [
            'id'                     => $t->id,
            'paid'                   => (int) $t->paid,
            'thumbnail_full_url'     => $thumb ? $full_url . '/' . $thumb : null,
            'zip_full_url'           => $zip ? $full_url . '/' . $zip : null,
            'preview_video_full_url' => $preview ? $full_url . '/' . $preview : null,
        ];
    }

    /**
     * GET /api/ngd002/v1/getVideoCategory
     * Every active category, descending (newest first), each with its image URL.
     */
    public function getVideoCategory()
    {
        $full_url = url('upload');

        $categories = Ngd002VideoTemplateCategory::where('is_active', 1)
            ->orderBy('row_order', 'DESC')
            ->orderBy('id', 'DESC')
            ->with([
                'templates' => function ($query) {
                    $query->orderBy('row_order', 'DESC')->orderBy('id', 'DESC'); // last added / edited first
                },
            ])
            ->get();

        $data = $categories->map(function ($category) use ($full_url) {
            $thumbnail = $category->image
                ? $this->rel($category->name, 'category-thumbnail-image', $category->image)
                : null;

            return [
                'id'                 => $category->id,
                'name'               => $category->name,
                'thumbnail_full_url' => $thumbnail ? $full_url . '/' . $thumbnail : null,
                'templates'          => $category->templates->map(
                    fn ($t) => $this->mapTemplate($category, $t, $full_url)
                )->values(),
            ];
        })->values();

        return response()->json([
            'status'  => true,
            'message' => 'Categories fetched successfully',
            'data'    => $data,
        ], 200);
    }

    /**
     * POST /api/ngd002/v1/getVideoTemplatesByCategoryId   body: { category_id }
     * All video templates of the given active category, newest / last-edited first.
     */
    public function getVideoTemplatesByCategoryId(Request $request)
    {
        $full_url = url('upload');

        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:' . Ngd002VideoTemplateCategory::tableName() . ',id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $category = Ngd002VideoTemplateCategory::with([
            'templates' => function ($query) {
                $query->orderBy('row_order', 'DESC')->orderBy('id', 'DESC');
            },
        ])
            ->where('id', $request->category_id)
            ->where('is_active', 1)
            ->first();

        if (! $category) {
            return response()->json([
                'status'  => false,
                'message' => 'Category not found or inactive',
                'data'    => null,
            ], 404);
        }

        $templates = $category->templates->map(
            fn ($t) => $this->mapTemplate($category, $t, $full_url)
        )->values();

        $thumbnail = $category->image
            ? $this->rel($category->name, 'category-thumbnail-image', $category->image)
            : null;

        return response()->json([
            'status'  => true,
            'message' => 'Category video templates fetched successfully',
            'data'    => [
                'id'                 => $category->id,
                'name'               => $category->name,
                'thumbnail_full_url' => $thumbnail ? $full_url . '/' . $thumbnail : null,
                'templates'          => $templates,
            ],
        ], 200);
    }
}
