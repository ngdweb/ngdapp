<?php

namespace App\Http\Controllers;

use App\Models\Ngd002Frame;
use App\Models\Ngd002FrameCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class Ngd002FrameController extends Controller
{
    /** Save an uploaded file under a guaranteed-unique, timestamped name. */
    private function saveFile($file, string $destPath): string
    {
        if (! File::exists($destPath)) {
            File::makeDirectory($destPath, 0777, true, true);
        }

        $base = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext  = $file->getClientOriginalExtension();

        do {
            $name = $base . '_' . (int) (microtime(true) * 1000) . '_' . random_int(1000, 9999) . '.' . $ext;
        } while (File::exists($destPath . '/' . $name));

        $file->move($destPath, $name);

        return $name;
    }

    private function thumbDir(Ngd002FrameCategory $category): string
    {
        return public_path('upload/ngd002/frame/' . $category->category_name . '/frame_thumbnail');
    }

    private function zipDir(Ngd002FrameCategory $category): string
    {
        return public_path('upload/ngd002/frame/' . $category->category_name . '/frame_zip');
    }

    private function frontDir(Ngd002FrameCategory $category): string
    {
        return public_path('upload/ngd002/frame/' . $category->category_name . '/frame_front');
    }

    private function backDir(Ngd002FrameCategory $category): string
    {
        return public_path('upload/ngd002/frame/' . $category->category_name . '/frame_back');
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

    /** Delete a file by name inside a directory, if it exists. */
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
     * Build the ordered frames array from the request, honouring the drag order.
     *
     * Each frame carries: thumbnail_path (primary image + identity key), has_zip,
     * zip_path, front_image_path, back_image_path, is_paid, status, frame_index.
     * The ZIP toggle picks the asset: has_zip=1 stores a zip (front/back stay null);
     * has_zip=0 stores front + back images (zip stays null).
     */
    private function assembleFrames(Request $request, Ngd002FrameCategory $category, ?Ngd002FrameCategory $old = null): array
    {
        $old = $old ?: $category;
        $thumbDest = $this->thumbDir($category);
        $zipDest   = $this->zipDir($category);
        $frontDest = $this->frontDir($category);
        $backDest  = $this->backDir($category);
        $oldThumbDir = $this->thumbDir($old);
        $oldZipDir   = $this->zipDir($old);
        $oldFrontDir = $this->frontDir($old);
        $oldBackDir  = $this->backDir($old);
        $categoryChanged = $old->id !== $category->id;

        $order          = $this->decodeOrder($request->input('frame_order'));
        $keepThumbPaths = $request->input('keep_thumbnail_paths', []);
        $keepZipPaths   = $request->input('keep_zip_paths', []);
        $keepFrontPaths = $request->input('keep_front_paths', []);
        $keepBackPaths  = $request->input('keep_back_paths', []);
        $keepHasZip     = $request->input('keep_has_zip', []);
        $keepPaid       = $request->input('keep_paid', []);
        $keepStatus     = $request->input('keep_status', []);
        $keepThumbs     = $request->file('keep_thumbnails', []);
        $keepZips       = $request->file('keep_zips', []);
        $keepFronts     = $request->file('keep_fronts', []);
        $keepBacks      = $request->file('keep_backs', []);

        $newThumbs = $request->file('new_thumbnails', []);
        $newZips   = $request->file('new_zips', []);
        $newFronts = $request->file('new_fronts', []);
        $newBacks  = $request->file('new_backs', []);
        $newHasZip = $request->input('new_has_zip', []);
        $newPaid   = $request->input('new_paid', []);
        $newStatus = $request->input('new_status', []);

        $frames = [];
        $i = 0;

        foreach ($order as $key) {
            // ----- Kept (existing) frame -----
            if (array_key_exists($key, $keepThumbPaths) && ! empty($keepThumbPaths[$key])) {
                $thumbPath = $keepThumbPaths[$key];
                $zipPath   = $keepZipPaths[$key] ?? null;
                $frontPath = $keepFrontPaths[$key] ?? null;
                $backPath  = $keepBackPaths[$key] ?? null;
                $hasZip    = ! empty($keepHasZip[$key]) ? 1 : 0;

                // Thumbnail (optional replacement).
                if (! empty($keepThumbs[$key])) {
                    $this->deleteIn($oldThumbDir, $thumbPath);
                    $thumbPath = $this->saveFile($keepThumbs[$key], $thumbDest);
                } elseif ($categoryChanged) {
                    $this->moveFile($oldThumbDir . '/' . $thumbPath, $thumbDest . '/' . $thumbPath);
                }

                if ($hasZip) {
                    // ZIP on → keep/replace the zip, drop any front/back files.
                    if (! empty($keepZips[$key])) {
                        $this->deleteIn($oldZipDir, $zipPath);
                        $zipPath = $this->saveFile($keepZips[$key], $zipDest);
                    } elseif ($categoryChanged && ! empty($zipPath)) {
                        $this->moveFile($oldZipDir . '/' . $zipPath, $zipDest . '/' . $zipPath);
                    }
                    $this->deleteIn($oldFrontDir, $frontPath);
                    $this->deleteIn($oldBackDir, $backPath);
                    $frontPath = null;
                    $backPath  = null;
                } else {
                    // ZIP off → keep/replace front + back images, drop the zip.
                    if (! empty($keepFronts[$key])) {
                        $this->deleteIn($oldFrontDir, $frontPath);
                        $frontPath = $this->saveFile($keepFronts[$key], $frontDest);
                    } elseif ($categoryChanged && ! empty($frontPath)) {
                        $this->moveFile($oldFrontDir . '/' . $frontPath, $frontDest . '/' . $frontPath);
                    }
                    if (! empty($keepBacks[$key])) {
                        $this->deleteIn($oldBackDir, $backPath);
                        $backPath = $this->saveFile($keepBacks[$key], $backDest);
                    } elseif ($categoryChanged && ! empty($backPath)) {
                        $this->moveFile($oldBackDir . '/' . $backPath, $backDest . '/' . $backPath);
                    }
                    $this->deleteIn($oldZipDir, $zipPath);
                    $zipPath = null;
                }

                $frames[] = [
                    'thumbnail_path'   => $thumbPath,
                    'has_zip'          => $hasZip,
                    'zip_path'         => ! empty($zipPath) ? $zipPath : null,
                    'front_image_path' => ! empty($frontPath) ? $frontPath : null,
                    'back_image_path'  => ! empty($backPath) ? $backPath : null,
                    'is_paid'          => ! empty($keepPaid[$key]) ? 1 : 0,
                    'status'           => isset($keepStatus[$key]) ? (int) $keepStatus[$key] : 1,
                    'frame_index'      => $i,
                ];
                $i++;

            // ----- New frame -----
            } elseif (! empty($newThumbs[$key])) {
                $thumbName = $this->saveFile($newThumbs[$key], $thumbDest);
                $hasZip    = ! empty($newHasZip[$key]) ? 1 : 0;

                if ($hasZip) {
                    $zipName   = ! empty($newZips[$key]) ? $this->saveFile($newZips[$key], $zipDest) : null;
                    $frontName = null;
                    $backName  = null;
                } else {
                    $zipName   = null;
                    $frontName = ! empty($newFronts[$key]) ? $this->saveFile($newFronts[$key], $frontDest) : null;
                    $backName  = ! empty($newBacks[$key]) ? $this->saveFile($newBacks[$key], $backDest) : null;
                }

                $frames[] = [
                    'thumbnail_path'   => $thumbName,
                    'has_zip'          => $hasZip,
                    'zip_path'         => $zipName,
                    'front_image_path' => $frontName,
                    'back_image_path'  => $backName,
                    'is_paid'          => ! empty($newPaid[$key]) ? 1 : 0,
                    'status'           => isset($newStatus[$key]) ? (int) $newStatus[$key] : 1,
                    'frame_index'      => $i,
                ];
                $i++;
            }
        }

        // Top of the builder (newest / last-edited) gets the HIGHEST frame_index,
        // so the descending API & lists return the last added/edited frame first.
        $n = count($frames);
        foreach ($frames as $pos => $f) {
            $frames[$pos]['frame_index'] = $n - 1 - $pos;
        }

        return $frames;
    }

    public function index()
    {
        $categories      = Ngd002FrameCategory::orderBy('sort_order')->orderBy('id', 'desc')->get();
        $usedCategoryIds = Ngd002Frame::pluck('category_id')->toArray();
        $query           = Ngd002Frame::with('category')->orderBy('id', 'DESC');

        if ($search = request('search')) {
            $query->whereHas('category', fn ($q) => $q->where('category_name', 'like', "%{$search}%"));
        }
        if ($categoryFilter = request('category_filter')) {
            $query->where('category_id', $categoryFilter);
        }

        $perPage = request('per_page', 10);
        $frames  = $query->paginate($perPage)->appends([
            'search'          => request('search'),
            'per_page'        => $perPage,
            'category_filter' => request('category_filter'),
        ]);

        if (request()->ajax()) {
            $view = view('ngd002.frames.index', compact('categories', 'frames', 'usedCategoryIds'))->renderSections();

            return response()->json([
                'table'      => $view['table'] ?? '',
                'pagination' => $view['pagination'] ?? '',
                'total'      => $frames->total(),
            ]);
        }

        return view('ngd002.frames.index', compact('categories', 'frames', 'usedCategoryIds'));
    }

    public function create()
    {
        $categories      = Ngd002FrameCategory::orderBy('sort_order')->orderBy('id', 'desc')->get();
        $usedCategoryIds = Ngd002Frame::pluck('category_id')->toArray();

        return view('ngd002.frames.form', compact('categories', 'usedCategoryIds'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id'      => ['required', 'exists:' . Ngd002FrameCategory::tableName() . ',id', 'unique:' . Ngd002Frame::tableName() . ',category_id'],
            'frame_order'      => ['required', 'string'],
            'new_thumbnails'   => ['required', 'array', 'min:1'],
            'new_thumbnails.*' => ['required', 'image', 'mimes:webp', 'max:20048'],
            'new_zips.*'       => ['nullable', 'file', 'mimes:zip', 'max:51200'],
            'new_fronts.*'     => ['nullable', 'image', 'mimes:webp,png', 'max:20048'],
            'new_backs.*'      => ['nullable', 'image', 'mimes:webp,png', 'max:20048'],
        ], [
            'category_id.unique'   => 'A frame record for this category already exists.',
            'new_thumbnails.required' => 'Add at least one frame (thumbnail).',
        ]);

        $category = Ngd002FrameCategory::findOrFail($request->category_id);

        DB::beginTransaction();
        try {
            $framesArray = $this->assembleFrames($request, $category, $category);
            if (empty($framesArray)) {
                DB::rollBack();
                if ($request->ajax()) {
                    return response()->json(['message' => 'Add at least one frame.', 'errors' => ['new_thumbnails' => ['Add at least one frame.']]], 422);
                }

                return back()->withInput()->withErrors(['new_thumbnails' => 'Add at least one frame.']);
            }

            Ngd002Frame::create(['category_id' => $category->id, 'frames' => $framesArray]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $request->ajax()
            ? response()->json(['success' => true, 'message' => 'Frame(s) added successfully!'])
            : redirect()->route('ngd002.frames.index')->with('success', 'Frame(s) added successfully!');
    }

    public function edit($id)
    {
        $frame           = Ngd002Frame::with('category')->findOrFail($id);
        $categories      = Ngd002FrameCategory::orderBy('sort_order')->orderBy('id', 'desc')->get();
        $usedCategoryIds = Ngd002Frame::where('id', '!=', $id)->pluck('category_id')->toArray();

        return view('ngd002.frames.form', compact('frame', 'categories', 'usedCategoryIds'));
    }

    public function update(Request $request, $id)
    {
        $frame = Ngd002Frame::with('category')->findOrFail($id);

        $request->validate([
            'category_id'       => ['required', 'exists:' . Ngd002FrameCategory::tableName() . ',id', 'unique:' . Ngd002Frame::tableName() . ',category_id,' . $id . ',id'],
            'frame_order'       => ['required', 'string'],
            'keep_thumbnails.*' => ['nullable', 'image', 'mimes:webp', 'max:20048'],
            'keep_zips.*'       => ['nullable', 'file', 'mimes:zip', 'max:51200'],
            'keep_fronts.*'     => ['nullable', 'image', 'mimes:webp,png', 'max:20048'],
            'keep_backs.*'      => ['nullable', 'image', 'mimes:webp,png', 'max:20048'],
            'new_thumbnails.*'  => ['nullable', 'image', 'mimes:webp', 'max:20048'],
            'new_zips.*'        => ['nullable', 'file', 'mimes:zip', 'max:51200'],
            'new_fronts.*'      => ['nullable', 'image', 'mimes:webp,png', 'max:20048'],
            'new_backs.*'       => ['nullable', 'image', 'mimes:webp,png', 'max:20048'],
        ], ['category_id.unique' => 'A frame record for this category already exists.']);

        $oldCategory = $frame->category;
        $newCategory = Ngd002FrameCategory::findOrFail($request->category_id);

        DB::beginTransaction();
        try {
            $keptThumbSet = array_values(array_filter($request->input('keep_thumbnail_paths', [])));
            $oldThumbDir  = $this->thumbDir($oldCategory);
            $oldZipDir    = $this->zipDir($oldCategory);
            $oldFrontDir  = $this->frontDir($oldCategory);
            $oldBackDir   = $this->backDir($oldCategory);

            // Delete every file of frames the user removed in the builder.
            foreach ($frame->frames ?? [] as $existing) {
                $thumb = $existing['thumbnail_path'] ?? null;
                if (! empty($thumb) && ! in_array($thumb, $keptThumbSet, true)) {
                    $this->deleteIn($oldThumbDir, $thumb);
                    $this->deleteIn($oldZipDir, $existing['zip_path'] ?? null);
                    $this->deleteIn($oldFrontDir, $existing['front_image_path'] ?? null);
                    $this->deleteIn($oldBackDir, $existing['back_image_path'] ?? null);
                }
            }

            $framesArray = $this->assembleFrames($request, $newCategory, $oldCategory);
            if (empty($framesArray)) {
                DB::rollBack();
                if ($request->ajax()) {
                    return response()->json(['message' => 'A frame record must have at least one frame.', 'errors' => ['frame_order' => ['A frame record must have at least one frame.']]], 422);
                }

                return back()->withInput()->withErrors(['frame_order' => 'A frame record must have at least one frame.']);
            }

            $frame->update(['category_id' => $newCategory->id, 'frames' => $framesArray]);

            if ($oldCategory->id !== $newCategory->id && Ngd002Frame::where('category_id', $oldCategory->id)->count() < 1) {
                foreach ([$oldThumbDir, $oldZipDir, $oldFrontDir, $oldBackDir] as $dir) {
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
        $redirectUrl = route('ngd002.frames.index', $params);

        return ($request->ajax() || $request->wantsJson())
            ? response()->json(['success' => true, 'message' => 'Frame record updated successfully!', 'redirect' => $redirectUrl])
            : redirect()->to($redirectUrl)->with('success', 'Frame record updated successfully!');
    }

    /** JSON list of a category's frames (ordered), for the Index reorder + View-more popups. */
    public function categoryFrames($id)
    {
        $category = Ngd002FrameCategory::findOrFail($id);
        $record   = Ngd002Frame::where('category_id', $id)->first();
        $cat      = rawurlencode($category->category_name);
        $appBase  = 'upload/ngd002/frame/' . $cat;

        $frames = collect($record->frames ?? [])
            ->sortByDesc('frame_index')
            ->values()
            ->map(function ($f) use ($appBase) {
                $thumb  = $f['thumbnail_path'] ?? null;
                $zip    = $f['zip_path'] ?? null;
                $front  = $f['front_image_path'] ?? null;
                $back   = $f['back_image_path'] ?? null;
                // Old records (pre-toggle) were zip-based.
                $hasZip = (int) ($f['has_zip'] ?? 1);

                $thumbUrl = $thumb ? url($appBase . '/frame_thumbnail/' . rawurlencode($thumb)) : null;

                return [
                    'thumbnail_path'  => $thumb,
                    'thumbnail_url'   => $thumbUrl,
                    'thumb_url'       => $thumbUrl,
                    'has_zip'         => $hasZip,
                    'zip_url'         => ($hasZip && $zip) ? url($appBase . '/frame_zip/' . rawurlencode($zip)) : null,
                    'front_image_url' => (! $hasZip && $front) ? url($appBase . '/frame_front/' . rawurlencode($front)) : null,
                    'back_image_url'  => (! $hasZip && $back) ? url($appBase . '/frame_back/' . rawurlencode($back)) : null,
                    'is_paid'         => (int) ($f['is_paid'] ?? 0),
                    'status'          => (int) ($f['status'] ?? 1),
                ];
            });

        return response()->json(['frames' => $frames]);
    }

    /** Save the drag-and-drop order of frames within one category (Index popup). */
    public function updateOrder(Request $request)
    {
        $request->validate([
            'category_id' => ['required', 'exists:' . Ngd002FrameCategory::tableName() . ',id'],
            'order'       => ['required', 'array', 'min:1'],
            'order.*'     => ['string'],
        ]);

        $record = Ngd002Frame::where('category_id', $request->category_id)->firstOrFail();
        $byPath = collect($record->frames ?? [])->keyBy('thumbnail_path');

        $ordered = [];
        $i = 0;
        foreach ($request->input('order') as $thumbPath) {
            if ($byPath->has($thumbPath)) {
                $f = $byPath->get($thumbPath);
                $f['frame_index'] = $i++;
                $ordered[] = $f;
                $byPath->forget($thumbPath);
            }
        }
        foreach ($byPath as $f) {
            $f['frame_index'] = $i++;
            $ordered[] = $f;
        }

        // Top of the reorder list (newest) gets the highest frame_index (descending API).
        $n = count($ordered);
        foreach ($ordered as $pos => $f) {
            $ordered[$pos]['frame_index'] = $n - 1 - $pos;
        }

        $record->update(['frames' => $ordered]);

        return response()->json(['success' => true, 'message' => 'Frame order saved successfully!']);
    }

    public function destroy($id)
    {
        $frame     = Ngd002Frame::with('category')->findOrFail($id);
        $category  = $frame->category;
        $thumbDest = $this->thumbDir($category);
        $zipDest   = $this->zipDir($category);
        $frontDest = $this->frontDir($category);
        $backDest  = $this->backDir($category);

        foreach ($frame->frames ?? [] as $f) {
            $this->deleteIn($thumbDest, $f['thumbnail_path'] ?? null);
            $this->deleteIn($zipDest, $f['zip_path'] ?? null);
            $this->deleteIn($frontDest, $f['front_image_path'] ?? null);
            $this->deleteIn($backDest, $f['back_image_path'] ?? null);
        }

        $frame->delete();

        if (Ngd002Frame::where('category_id', $category->id)->count() < 1) {
            foreach ([$thumbDest, $zipDest, $frontDest, $backDest] as $dir) {
                if (File::exists($dir)) {
                    File::deleteDirectory($dir);
                }
            }
        }

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Frame record deleted successfully!']);
        }

        $total = Ngd002Frame::count();
        $perPage = (int) request('per_page', 10);
        $lastPage = (int) max(1, ceil($total / $perPage));
        $page = (int) request('page', 1);
        if ($page > $lastPage) {
            $page = $lastPage;
        }

        return redirect()->route('ngd002.frames.index', array_filter([
            'page'            => $page > 1 ? $page : null,
            'search'          => request('search'),
            'category_filter' => request('category_filter'),
            'per_page'        => request('per_page'),
        ]))->with('success', 'Frame record deleted successfully!');
    }
}
