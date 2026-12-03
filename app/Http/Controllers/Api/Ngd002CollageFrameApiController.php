<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ngd002CollageFrame;
use App\Models\Ngd002CollageFrameCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * NGD002 Collage Frame API — ported from the AI-collage-maker Frame API.
 * Same response shape and variables; only the storage base differs
 * (upload/ngd002/collage-frame/...). Served under the ngd002 API base:
 *   GET  /api/ngd002/v1/get_frame_category
 *   POST /api/ngd002/v1/get_frame_by_category_id   body: { category_id }
 */
class Ngd002CollageFrameApiController extends Controller
{
    /** Relative path (under /upload) for a stored file. */
    private function rel(string $categoryName, string $sub, string $file): string
    {
        return 'ngd002/collage-frame/' . rawurlencode($categoryName) . '/' . $sub . '/' . rawurlencode($file);
    }

    public function get_frame_category()
    {
        $full_url = url('upload');

        $categories = Ngd002CollageFrameCategory::where('is_active', 1)
            ->orderBy('row_order', 'DESC')
            ->with([
                'frames' => function ($query) {
                    $query->orderBy('row_order', 'DESC');
                },
            ])->get();

        $data = $categories->map(function ($category) use ($full_url) {

            $freeFrames = [];
            $paidFrames = [];

            foreach ($category->frames as $frame) {

                if (! is_array($frame->images)) {
                    continue;
                }

                $images     = $frame->images;
                $types      = $frame->image_types ?? [];
                $thumbnails = $frame->frame_thumbnail ?? [];
                $counts     = $frame->image_input_counts ?? [];

                foreach ($images as $key => $img) {

                    if (! is_string($img)) {
                        continue;
                    }

                    $type = $types[$key] ?? 'free';

                    $relativePath = $this->rel($category->name, 'frame', $img);

                    $thumbRelative = isset($thumbnails[$key]) && ! empty($thumbnails[$key])
                        ? $this->rel($category->name, 'frame_thumbnail_image', $thumbnails[$key])
                        : null;

                    $frameData = [
                        'url'                      => $relativePath,
                        'url_full_url'             => $full_url . '/' . $relativePath,
                        'type'                     => $type,
                        'image_input_count'        => $counts[$key] ?? 1,
                        'frame_thumbnail'          => $thumbRelative,
                        'frame_thumbnail_full_url' => $thumbRelative
                            ? $full_url . '/' . $thumbRelative
                            : null,
                    ];

                    if ($type == 'free') {
                        $freeFrames[] = $frameData;
                    } else {
                        $paidFrames[] = $frameData;
                    }
                }
            }

            /*
            |------------------------------------------------------------------
            | First 2 -> Free (if available); remaining -> Paid.
            | If free not available, fill with paid. Total only 5 frames.
            |------------------------------------------------------------------
            */
            $finalFrames = [];

            $firstTwoFree = array_slice($freeFrames, 0, 2);
            $finalFrames  = array_merge($finalFrames, $firstTwoFree);

            if (count($finalFrames) < 2) {
                $needed      = 2 - count($finalFrames);
                $finalFrames = array_merge($finalFrames, array_slice($paidFrames, 0, $needed));
                $paidFrames  = array_slice($paidFrames, $needed);
            }

            $finalFrames = array_merge($finalFrames, array_slice($paidFrames, 0, 3));
            $finalFrames = array_slice($finalFrames, 0, 5);

            $thumbnail = $category->image
                ? $this->rel($category->name, 'category-thumbnail-image', $category->image)
                : null;

            return [
                'id'                 => $category->id,
                'name'               => $category->name,
                'thumbnail'          => $thumbnail,
                'thumbnail_full_url' => $thumbnail ? $full_url . '/' . $thumbnail : null,
                'frames'             => $finalFrames,
            ];
        })->filter(function ($item) {
            return count($item['frames']) > 0;
        })->values();

        return response()->json([
            'status'  => true,
            'message' => 'Categories fetched successfully',
            'data'    => $data,
        ], 200);
    }

    public function get_frame_by_category_id(Request $request)
    {
        $full_url = url('upload');

        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:' . Ngd002CollageFrameCategory::tableName() . ',id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $category = Ngd002CollageFrameCategory::with([
            'frames' => function ($query) {
                $query->orderBy('row_order', 'DESC');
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

        $allImages = [];
        foreach ($category->frames as $frame) {
            if (is_array($frame->images)) {
                $thumbnails = $frame->frame_thumbnail ?? [];
                $types      = $frame->image_types ?? [];
                $counts     = $frame->image_input_counts ?? [];

                foreach ($frame->images as $key => $img) {
                    if (! is_string($img)) {
                        continue;
                    }
                    $relativePath  = $this->rel($category->name, 'frame', $img);
                    $thumbRelative = isset($thumbnails[$key]) && ! empty($thumbnails[$key])
                        ? $this->rel($category->name, 'frame_thumbnail_image', $thumbnails[$key])
                        : null;

                    $allImages[] = [
                        'url'                      => $relativePath,
                        'url_full_url'             => $full_url . '/' . $relativePath,
                        'type'                     => $types[$key] ?? 'free',
                        'image_input_count'        => $counts[$key] ?? 1,
                        'frame_thumbnail'          => $thumbRelative,
                        'frame_thumbnail_full_url' => $thumbRelative ? $full_url . '/' . $thumbRelative : null,
                    ];
                }
            }
        }

        $thumbnail = $category->image
            ? $this->rel($category->name, 'category-thumbnail-image', $category->image)
            : null;

        return response()->json([
            'status'  => true,
            'message' => 'Category frames fetched successfully',
            'data'    => [
                'id'                 => $category->id,
                'name'               => $category->name,
                'thumbnail'          => $thumbnail,
                'thumbnail_full_url' => $thumbnail ? $full_url . '/' . $thumbnail : null,
                'frames'             => $allImages,
            ],
        ], 200);
    }
}
