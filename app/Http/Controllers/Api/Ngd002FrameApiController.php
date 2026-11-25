<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ngd002Frame;
use App\Models\Ngd002FrameCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class Ngd002FrameApiController extends Controller
{
    /** Absolute base for ngd002 uploaded media. */
    private function uploadBase(): string
    {
        return url('/') . '/upload/ngd002/';
    }

    private function enc(string $url): string
    {
        return str_replace(' ', '%20', $url);
    }

    /**
     * GET /api/ngd002/v1/getCategory
     * Active categories that own a frame record, in descending (newest-first) order,
     * each with its image URL and up to 5 preview (shown) frames.
     */
    public function getCategory()
    {
        $categories = Ngd002FrameCategory::select('id', 'category_name', 'category_image', 'sort_order')
            ->where('status', 1)
            ->whereIn('id', fn ($q) => $q->select('category_id')->from(Ngd002Frame::tableName()))
            ->orderBy('sort_order')
            ->orderBy('id', 'desc')
            ->get();

        if ($categories->isEmpty()) {
            return response()->json(['status' => false, 'message' => 'No frame categories found', 'data' => []], 404);
        }

        $frameRecords = Ngd002Frame::whereIn('category_id', $categories->pluck('id'))
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy('category_id');

        $up = $this->uploadBase();

        $categories->transform(function ($category) use ($frameRecords, $up) {
            $name = $category->category_name;
            $category->category_image_full_url = $category->category_image
                ? $this->enc($up . "frame/{$name}/category_thumbnail_frame/{$category->category_image}")
                : null;
            unset($category->category_image, $category->sort_order);

            $allFrames = [];
            foreach ($frameRecords->get($category->id, collect()) as $record) {
                foreach ($record->frames ?? [] as $f) {
                    if ((int) ($f['status'] ?? 1) !== 1) {
                        continue; // only shown frames
                    }
                    $thumb = $f['thumbnail_path'] ?? null;
                    if (empty($thumb)) {
                        continue; // thumbnail is the frame's image
                    }
                    $zip    = $f['zip_path'] ?? null;
                    $front  = $f['front_image_path'] ?? null;
                    $back   = $f['back_image_path'] ?? null;
                    $hasZip = (int) ($f['has_zip'] ?? 1); // old records were zip-based

                    $allFrames[] = [
                        'sort'                 => $f['frame_index'] ?? 0,
                        'has_zip'              => $hasZip,
                        'thumbnail_full_url'   => $this->enc($up . "frame/{$name}/frame_thumbnail/" . basename($thumb)),
                        'zip_full_url'         => ($hasZip && $zip) ? $this->enc($up . "frame/{$name}/frame_zip/" . basename($zip)) : null,
                        'front_image_full_url' => (! $hasZip && $front) ? $this->enc($up . "frame/{$name}/frame_front/" . basename($front)) : null,
                        'back_image_full_url'  => (! $hasZip && $back) ? $this->enc($up . "frame/{$name}/frame_back/" . basename($back)) : null,
                        'is_paid'              => (int) ($f['is_paid'] ?? 0),
                    ];
                }
            }
            usort($allFrames, fn ($a, $b) => $b['sort'] <=> $a['sort']); // descending

            $category->frames = array_values(array_map(fn ($i) => [
                'has_zip'              => $i['has_zip'],
                'thumbnail_full_url'   => $i['thumbnail_full_url'],
                'zip_full_url'         => $i['zip_full_url'],
                'front_image_full_url' => $i['front_image_full_url'],
                'back_image_full_url'  => $i['back_image_full_url'],
                'is_paid'              => $i['is_paid'],
            ], array_slice($allFrames, 0, 5)));

            return $category;
        });

        $categories = $categories->filter(fn ($c) => ! empty($c->frames))->values();

        if ($categories->isEmpty()) {
            return response()->json(['status' => false, 'message' => 'No frame categories found', 'data' => []], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Frame categories fetched successfully',
            'data' => $categories,
        ]);
    }

    /**
     * POST /api/ngd002/v1/getFramesByCategoryId   body: { category_id }
     * Shown frames of a category, descending by index, each with its own index,
     * frame / thumbnail / zip URLs and the paid flag.
     */
    public function getFramesByCategoryId(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:' . Ngd002FrameCategory::tableName() . ',id',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first(), 'data' => []], 422);
        }

        $category = Ngd002FrameCategory::find($request->category_id);
        if (! $category) {
            return response()->json(['status' => false, 'message' => 'Category not found', 'data' => []], 404);
        }
        if ($category->status == 0) {
            return response()->json(['status' => false, 'message' => 'This category is inactive', 'data' => []], 403);
        }

        $name = $category->category_name;
        $up   = $this->uploadBase();

        $allFrames = [];
        foreach (Ngd002Frame::where('category_id', $request->category_id)->orderBy('id', 'desc')->get() as $record) {
            foreach ($record->frames ?? [] as $f) {
                if ((int) ($f['status'] ?? 1) !== 1) {
                    continue; // only shown frames
                }
                $thumb = $f['thumbnail_path'] ?? null;
                $zip   = $f['zip_path'] ?? null;
                $front = $f['front_image_path'] ?? null;
                $back  = $f['back_image_path'] ?? null;
                // Old records (pre-toggle) were zip-based.
                $hasZip = (int) ($f['has_zip'] ?? 1);

                $allFrames[] = [
                    'sort'                    => $f['frame_index'] ?? 0,
                    'has_zip'                 => $hasZip,
                    'thumbnail_full_url'      => $thumb ? $this->enc($up . "frame/{$name}/frame_thumbnail/" . basename($thumb)) : null,
                    // ZIP on  → zip URL set, front/back blank.
                    // ZIP off → front/back URLs set, zip blank.
                    'zip_full_url'            => ($hasZip && $zip) ? $this->enc($up . "frame/{$name}/frame_zip/" . basename($zip)) : null,
                    'front_image_full_url'    => (! $hasZip && $front) ? $this->enc($up . "frame/{$name}/frame_front/" . basename($front)) : null,
                    'back_image_full_url'     => (! $hasZip && $back) ? $this->enc($up . "frame/{$name}/frame_back/" . basename($back)) : null,
                    'is_paid'                 => (int) ($f['is_paid'] ?? 0),
                ];
            }
        }

        if (empty($allFrames)) {
            return response()->json(['status' => false, 'message' => 'No frames found for this category', 'data' => []], 404);
        }

        usort($allFrames, fn ($a, $b) => $b['sort'] <=> $a['sort']); // descending

        $data = [];
        foreach ($allFrames as $f) {
            $data[] = [
                'has_zip'              => $f['has_zip'],
                'thumbnail_full_url'   => $f['thumbnail_full_url'],
                'zip_full_url'         => $f['zip_full_url'],
                'front_image_full_url' => $f['front_image_full_url'],
                'back_image_full_url'  => $f['back_image_full_url'],
                'is_paid'              => $f['is_paid'],
            ];
        }

        return response()->json([
            'status' => true,
            'message' => 'Frames fetched successfully',
            'data' => $data,
        ]);
    }
}
