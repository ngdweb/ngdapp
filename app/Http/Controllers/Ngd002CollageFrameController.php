<?php

namespace App\Http\Controllers;

use App\Models\Ngd002CollageFrame;
use App\Models\Ngd002CollageFrameCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class Ngd002CollageFrameController extends Controller
{
    /** Save an uploaded file under a guaranteed-unique, timestamped name. */
    private function saveFile($file, string $destPath): string
    {
        if (! File::exists($destPath)) {
            File::makeDirectory($destPath, 0777, true, true);
        }

        $base = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext  = $file->getClientOriginalExtension() ?: 'webp';

        do {
            $name = $base . '_' . (int) (microtime(true) * 1000) . '_' . random_int(1000, 9999) . '.' . $ext;
        } while (File::exists($destPath . '/' . $name));

        $file->move($destPath, $name);

        return $name;
    }

    private function frameDir(Ngd002CollageFrameCategory $category): string
    {
        return public_path('upload/ngd002/collage-frame/' . $category->name . '/frame');
    }

    private function thumbDir(Ngd002CollageFrameCategory $category): string
    {
        return public_path('upload/ngd002/collage-frame/' . $category->name . '/frame_thumbnail_image');
    }

    private function moveFile(string $from, string $to): void
    {
        if (! File::exists($from)) {
            return;
        }
        $dir = dirname($to);
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0777, true, true);
        }
        File::move($from, $to);
    }

    private function deleteIn(string $dir, ?string $name): void
    {
        if (! empty($name) && File::exists($dir . '/' . $name)) {
            File::delete($dir . '/' . $name);
        }
    }

    private function decodeOrder($raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Build the four parallel arrays (images, image_input_counts, image_types,
     * frame_thumbnail) in the dragged order. Top row = first in the arrays =
     * first in the API response.
     */
    private function assembleArrays(Request $request, Ngd002CollageFrameCategory $category, ?Ngd002CollageFrameCategory $old = null): array
    {
        $old = $old ?: $category;
        $frameDest = $this->frameDir($category);
        $thumbDest = $this->thumbDir($category);
        $oldFrameDir = $this->frameDir($old);
        $oldThumbDir = $this->thumbDir($old);
        $categoryChanged = $old->id !== $category->id;

        $order         = $this->decodeOrder($request->input('frame_order'));
        $keepImagePath = $request->input('keep_images', []);
        $keepThumbPath = $request->input('keep_thumbs', []);
        $keepCounts    = $request->input('keep_counts', []);
        $keepTypes     = $request->input('keep_types', []);
        $keepImageFile = $request->file('keep_image_files', []);
        $keepThumbFile = $request->file('keep_thumb_files', []);

        $newImageFile = $request->file('new_image_files', []);
        $newThumbFile = $request->file('new_thumb_files', []);
        $newCounts    = $request->input('new_counts', []);
        $newTypes     = $request->input('new_types', []);

        $images = [];
        $counts = [];
        $types  = [];
        $thumbs = [];

        foreach ($order as $key) {
            // ----- Kept (existing) slot -----
            if (array_key_exists($key, $keepImagePath) && ! empty($keepImagePath[$key])) {
                $imageName = $keepImagePath[$key];
                $thumbName = $keepThumbPath[$key] ?? null;

                if (! empty($keepImageFile[$key])) {
                    $this->deleteIn($oldFrameDir, $imageName);
                    $imageName = $this->saveFile($keepImageFile[$key], $frameDest);
                } elseif ($categoryChanged) {
                    $this->moveFile($oldFrameDir . '/' . $imageName, $frameDest . '/' . $imageName);
                }

                if (! empty($keepThumbFile[$key])) {
                    $this->deleteIn($oldThumbDir, $thumbName);
                    $thumbName = $this->saveFile($keepThumbFile[$key], $thumbDest);
                } elseif ($categoryChanged && ! empty($thumbName)) {
                    $this->moveFile($oldThumbDir . '/' . $thumbName, $thumbDest . '/' . $thumbName);
                }

                $images[] = $imageName;
                $thumbs[] = ! empty($thumbName) ? $thumbName : null;
                $counts[] = max(1, (int) ($keepCounts[$key] ?? 1));
                $types[]  = ($keepTypes[$key] ?? 'free') === 'pro' ? 'pro' : 'free';

            // ----- New slot -----
            } elseif (! empty($newImageFile[$key])) {
                $imageName = $this->saveFile($newImageFile[$key], $frameDest);
                $thumbName = ! empty($newThumbFile[$key]) ? $this->saveFile($newThumbFile[$key], $thumbDest) : null;

                $images[] = $imageName;
                $thumbs[] = $thumbName;
                $counts[] = max(1, (int) ($newCounts[$key] ?? 1));
                $types[]  = ($newTypes[$key] ?? 'free') === 'pro' ? 'pro' : 'free';
            }
        }

        return [$images, $counts, $types, $thumbs];
    }

    public function index()
    {
        $categories      = Ngd002CollageFrameCategory::orderBy('row_order', 'desc')->orderBy('id', 'desc')->get();
        $usedCategoryIds = Ngd002CollageFrame::pluck('frame_category_id')->toArray();
        $query           = Ngd002CollageFrame::with('category')->orderBy('row_order', 'DESC')->orderBy('id', 'DESC');

        if ($search = request('search')) {
            $query->whereHas('category', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }
        if ($categoryFilter = request('category_filter')) {
            $query->where('frame_category_id', $categoryFilter);
        }

        $perPage = request('per_page', 10);
        $frames  = $query->paginate($perPage)->appends([
            'search'          => request('search'),
            'per_page'        => $perPage,
            'category_filter' => request('category_filter'),
        ]);

        if (request()->ajax()) {
            $view = view('ngd002.collage-frames.index', compact('categories', 'frames', 'usedCategoryIds'))->renderSections();

            return response()->json([
                'table'      => $view['table'] ?? '',
                'pagination' => $view['pagination'] ?? '',
                'total'      => $frames->total(),
            ]);
        }

        return view('ngd002.collage-frames.index', compact('categories', 'frames', 'usedCategoryIds'));
    }

    public function create()
    {
        $categories      = Ngd002CollageFrameCategory::orderBy('row_order', 'desc')->orderBy('id', 'desc')->get();
        $usedCategoryIds = Ngd002CollageFrame::pluck('frame_category_id')->toArray();

        return view('ngd002.collage-frames.form', compact('categories', 'usedCategoryIds'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'frame_category_id'   => ['required', 'exists:' . Ngd002CollageFrameCategory::tableName() . ',id', 'unique:' . Ngd002CollageFrame::tableName() . ',frame_category_id'],
            'frame_order'         => ['required', 'string'],
            'new_image_files'     => ['required', 'array', 'min:1'],
            'new_image_files.*'   => ['required', 'image', 'mimes:webp', 'max:20048'],
            'new_thumb_files.*'   => ['nullable', 'image', 'mimes:webp', 'max:20048'],
        ], [
            'frame_category_id.unique' => 'A collage frame record for this category already exists.',
            'new_image_files.required' => 'Add at least one image.',
            'new_image_files.*.mimes'  => 'Only .webp images are allowed.',
            'new_thumb_files.*.mimes'  => 'Only .webp images are allowed.',
        ]);

        $category = Ngd002CollageFrameCategory::findOrFail($request->frame_category_id);

        DB::beginTransaction();
        try {
            [$images, $counts, $types, $thumbs] = $this->assembleArrays($request, $category, $category);
            if (empty($images)) {
                DB::rollBack();
                if ($request->ajax()) {
                    return response()->json(['message' => 'Add at least one image.', 'errors' => ['new_image_files' => ['Add at least one image.']]], 422);
                }

                return back()->withInput()->withErrors(['new_image_files' => 'Add at least one image.']);
            }

            Ngd002CollageFrame::create([
                'frame_category_id'  => $category->id,
                'images'             => $images,
                'image_input_counts' => $counts,
                'image_types'        => $types,
                'frame_thumbnail'    => $thumbs,
                'row_order'          => (int) (Ngd002CollageFrame::max('row_order') ?? 0) + 1,
            ]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $request->ajax()
            ? response()->json(['success' => true, 'message' => 'Collage frame(s) added successfully!'])
            : redirect()->route('ngd002.collage-frames.index')->with('success', 'Collage frame(s) added successfully!');
    }

    public function edit($id)
    {
        $frame           = Ngd002CollageFrame::with('category')->findOrFail($id);
        $categories      = Ngd002CollageFrameCategory::orderBy('row_order', 'desc')->orderBy('id', 'desc')->get();
        $usedCategoryIds = Ngd002CollageFrame::where('id', '!=', $id)->pluck('frame_category_id')->toArray();

        return view('ngd002.collage-frames.form', compact('frame', 'categories', 'usedCategoryIds'));
    }

    public function update(Request $request, $id)
    {
        $frame = Ngd002CollageFrame::with('category')->findOrFail($id);

        $request->validate([
            'frame_category_id'  => ['required', 'exists:' . Ngd002CollageFrameCategory::tableName() . ',id', 'unique:' . Ngd002CollageFrame::tableName() . ',frame_category_id,' . $id . ',id'],
            'frame_order'        => ['required', 'string'],
            'keep_image_files.*' => ['nullable', 'image', 'mimes:webp', 'max:20048'],
            'keep_thumb_files.*' => ['nullable', 'image', 'mimes:webp', 'max:20048'],
            'new_image_files.*'  => ['nullable', 'image', 'mimes:webp', 'max:20048'],
            'new_thumb_files.*'  => ['nullable', 'image', 'mimes:webp', 'max:20048'],
        ], [
            'frame_category_id.unique' => 'A collage frame record for this category already exists.',
            'keep_image_files.*.mimes' => 'Only .webp images are allowed.',
            'keep_thumb_files.*.mimes' => 'Only .webp images are allowed.',
            'new_image_files.*.mimes'  => 'Only .webp images are allowed.',
            'new_thumb_files.*.mimes'  => 'Only .webp images are allowed.',
        ]);

        $oldCategory = $frame->category;
        $newCategory = Ngd002CollageFrameCategory::findOrFail($request->frame_category_id);

        DB::beginTransaction();
        try {
            $keptImageSet = array_values(array_filter($request->input('keep_images', [])));
            $keptThumbSet = array_values(array_filter($request->input('keep_thumbs', [])));
            $oldFrameDir  = $this->frameDir($oldCategory);
            $oldThumbDir  = $this->thumbDir($oldCategory);

            // Delete files of slots the user removed in the builder.
            foreach ($frame->images ?? [] as $img) {
                if (! empty($img) && ! in_array($img, $keptImageSet, true)) {
                    $this->deleteIn($oldFrameDir, $img);
                }
            }
            foreach ($frame->frame_thumbnail ?? [] as $thumb) {
                if (! empty($thumb) && ! in_array($thumb, $keptThumbSet, true)) {
                    $this->deleteIn($oldThumbDir, $thumb);
                }
            }

            [$images, $counts, $types, $thumbs] = $this->assembleArrays($request, $newCategory, $oldCategory);
            if (empty($images)) {
                DB::rollBack();
                if ($request->ajax()) {
                    return response()->json(['message' => 'A collage frame record must have at least one image.', 'errors' => ['frame_order' => ['A collage frame record must have at least one image.']]], 422);
                }

                return back()->withInput()->withErrors(['frame_order' => 'A collage frame record must have at least one image.']);
            }

            $frame->update([
                'frame_category_id'  => $newCategory->id,
                'images'             => $images,
                'image_input_counts' => $counts,
                'image_types'        => $types,
                'frame_thumbnail'    => $thumbs,
            ]);

            if ($oldCategory->id !== $newCategory->id && Ngd002CollageFrame::where('frame_category_id', $oldCategory->id)->count() < 1) {
                foreach ([$oldFrameDir, $oldThumbDir] as $dir) {
                    if (File::exists($dir)) {
                        File::deleteDirectory($dir);
                    }
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $params = array_filter([
            'page'            => $request->input('page') > 1 ? $request->input('page') : null,
            'search'          => $request->input('search'),
            'category_filter' => $request->input('category_filter'),
            'per_page'        => $request->input('per_page'),
        ]);
        $redirectUrl = route('ngd002.collage-frames.index', $params);

        return ($request->ajax() || $request->wantsJson())
            ? response()->json(['success' => true, 'message' => 'Collage frame record updated successfully!', 'redirect' => $redirectUrl])
            : redirect()->to($redirectUrl)->with('success', 'Collage frame record updated successfully!');
    }

    /** JSON list of a category's slots (ordered), for the Index reorder + View-more popups. */
    public function categoryFrames($id)
    {
        $category = Ngd002CollageFrameCategory::findOrFail($id);
        $record   = Ngd002CollageFrame::where('frame_category_id', $id)->first();
        $cat      = rawurlencode($category->name);
        $appBase  = 'upload/ngd002/collage-frame/' . $cat;

        $frames = [];
        if ($record) {
            $images = $record->images ?? [];
            $thumbs = $record->frame_thumbnail ?? [];
            $counts = $record->image_input_counts ?? [];
            $types  = $record->image_types ?? [];

            foreach ($images as $i => $img) {
                if (! is_string($img) || $img === '') {
                    continue;
                }
                $thumb = $thumbs[$i] ?? null;
                $frames[] = [
                    'image'             => $img,
                    'image_url'         => url($appBase . '/frame/' . rawurlencode($img)),
                    'thumb_url'         => ! empty($thumb) ? url($appBase . '/frame_thumbnail_image/' . rawurlencode($thumb)) : null,
                    'type'              => ($types[$i] ?? 'free') === 'pro' ? 'pro' : 'free',
                    'image_input_count' => (int) ($counts[$i] ?? 1),
                ];
            }
        }

        return response()->json(['frames' => $frames]);
    }

    /** Save the drag-and-drop order of slots within one category (Index popup). */
    public function updateOrder(Request $request)
    {
        $request->validate([
            'frame_category_id' => ['required', 'exists:' . Ngd002CollageFrameCategory::tableName() . ',id'],
            'order'             => ['required', 'array', 'min:1'],
            'order.*'           => ['string'],
        ]);

        $record = Ngd002CollageFrame::where('frame_category_id', $request->frame_category_id)->firstOrFail();

        $images = $record->images ?? [];
        $thumbs = $record->frame_thumbnail ?? [];
        $counts = $record->image_input_counts ?? [];
        $types  = $record->image_types ?? [];

        // Map current slots by image filename.
        $byImage = [];
        foreach ($images as $i => $img) {
            $byImage[$img] = [
                'image' => $img,
                'thumb' => $thumbs[$i] ?? null,
                'count' => (int) ($counts[$i] ?? 1),
                'type'  => ($types[$i] ?? 'free') === 'pro' ? 'pro' : 'free',
            ];
        }

        $oImages = [];
        $oThumbs = [];
        $oCounts = [];
        $oTypes  = [];
        foreach ($request->input('order') as $img) {
            if (isset($byImage[$img])) {
                $oImages[] = $byImage[$img]['image'];
                $oThumbs[] = $byImage[$img]['thumb'];
                $oCounts[] = $byImage[$img]['count'];
                $oTypes[]  = $byImage[$img]['type'];
                unset($byImage[$img]);
            }
        }
        // Any slots not named in the order keep their relative order at the end.
        foreach ($byImage as $slot) {
            $oImages[] = $slot['image'];
            $oThumbs[] = $slot['thumb'];
            $oCounts[] = $slot['count'];
            $oTypes[]  = $slot['type'];
        }

        $record->update([
            'images'             => $oImages,
            'frame_thumbnail'    => $oThumbs,
            'image_input_counts' => $oCounts,
            'image_types'        => $oTypes,
        ]);

        return response()->json(['success' => true, 'message' => 'Collage frame order saved successfully!']);
    }

    public function destroy($id)
    {
        $frame    = Ngd002CollageFrame::with('category')->findOrFail($id);
        $category = $frame->category;
        $frameDir = $this->frameDir($category);
        $thumbDir = $this->thumbDir($category);

        foreach ($frame->images ?? [] as $img) {
            $this->deleteIn($frameDir, $img);
        }
        foreach ($frame->frame_thumbnail ?? [] as $thumb) {
            $this->deleteIn($thumbDir, $thumb);
        }

        $frame->delete();

        if (Ngd002CollageFrame::where('frame_category_id', $category->id)->count() < 1) {
            foreach ([$frameDir, $thumbDir] as $dir) {
                if (File::exists($dir)) {
                    File::deleteDirectory($dir);
                }
            }
        }

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Collage frame record deleted successfully!']);
        }

        $total    = Ngd002CollageFrame::count();
        $perPage  = (int) request('per_page', 10);
        $lastPage = (int) max(1, ceil($total / $perPage));
        $page     = (int) request('page', 1);
        if ($page > $lastPage) {
            $page = $lastPage;
        }

        return redirect()->route('ngd002.collage-frames.index', array_filter([
            'page'            => $page > 1 ? $page : null,
            'search'          => request('search'),
            'category_filter' => request('category_filter'),
            'per_page'        => request('per_page'),
        ]))->with('success', 'Collage frame record deleted successfully!');
    }
}
