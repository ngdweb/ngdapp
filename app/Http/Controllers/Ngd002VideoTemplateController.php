<?php

namespace App\Http\Controllers;

use App\Models\Ngd002VideoTemplate;
use App\Models\Ngd002VideoTemplateCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class Ngd002VideoTemplateController extends Controller
{
    /** Per-app video-template storage base. */
    private function base(): string
    {
        return 'upload/ngd002/video-template';
    }

    /** Absolute folder for one file kind of a category (zip|thumbnail|preview_video). */
    private function dir(string $categoryName, string $sub): string
    {
        return public_path($this->base() . '/' . $categoryName . '/' . $sub);
    }

    /** Save an uploaded file under a guaranteed-unique, timestamped name. */
    private function saveFile($file, string $categoryName, string $sub): string
    {
        $dest = $this->dir($categoryName, $sub);
        if (! File::exists($dest)) {
            File::makeDirectory($dest, 0777, true, true);
        }

        $base = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext  = $file->getClientOriginalExtension();

        do {
            $name = $base . '_' . (int) (microtime(true) * 1000) . '_' . random_int(1000, 9999) . '.' . $ext;
        } while (File::exists($dest . '/' . $name));

        $file->move($dest, $name);

        return $name;
    }

    private function deleteFile(string $categoryName, string $sub, ?string $name): void
    {
        if (! empty($name) && File::exists($this->dir($categoryName, $sub) . '/' . $name)) {
            File::delete($this->dir($categoryName, $sub) . '/' . $name);
        }
    }

    /** Move an existing stored file into another category's folder (on category change). */
    private function moveFile(string $fromCat, string $toCat, string $sub, ?string $name): void
    {
        if (empty($name)) {
            return;
        }
        $src = $this->dir($fromCat, $sub) . '/' . $name;
        if (! File::exists($src)) {
            return;
        }
        $destDir = $this->dir($toCat, $sub);
        if (! File::exists($destDir)) {
            File::makeDirectory($destDir, 0777, true, true);
        }
        File::move($src, $destDir . '/' . $name);
    }

    /** Next row_order so freshly added / edited rows float to the top (shown first). */
    private function nextOrder(): int
    {
        return (int) (Ngd002VideoTemplate::max('row_order') ?? 0) + 1;
    }

    public function index()
    {
        // Flat list, newest / last-edited first. Shown all on one page so the
        // drag-reorder stays globally correct (API orders per-category by row_order).
        $templates = Ngd002VideoTemplate::with('category')
            ->orderBy('row_order', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $categories = Ngd002VideoTemplateCategory::orderBy('row_order', 'desc')->orderBy('id', 'desc')->get();

        if (request()->ajax()) {
            $view = view('ngd002.video-templates.index', compact('templates', 'categories'))->renderSections();

            return response()->json([
                'grid'  => $view['grid'] ?? '',
                'total' => $templates->count(),
            ]);
        }

        return view('ngd002.video-templates.index', compact('templates', 'categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id'   => ['required', 'exists:' . Ngd002VideoTemplateCategory::tableName() . ',id'],
            'thumbnail'     => ['required', 'image', 'max:20048'],
            'zip'           => ['required', 'file', 'mimes:zip', 'max:512000'],
            'preview_video' => ['required', 'file', 'extensions:mp4,mov,webm,avi,mkv,m4v', 'max:512000'],
            'paid'          => ['required', 'in:0,1'],
        ], [
            'thumbnail.required'     => 'A thumbnail image is required.',
            'thumbnail.image'        => 'The thumbnail must be a valid image file.',
            'zip.required'           => 'A .zip file is required.',
            'zip.mimes'              => 'The template file must be a .zip archive.',
            'preview_video.required' => 'A preview video is required.',
            'preview_video.extensions' => 'The preview video must be mp4, mov, webm, avi, mkv or m4v.',
        ]);

        $category = Ngd002VideoTemplateCategory::findOrFail($request->category_id);
        $cat      = $category->name;

        DB::beginTransaction();
        try {
            Ngd002VideoTemplate::create([
                'category_id'   => $category->id,
                'thumbnail'     => $this->saveFile($request->file('thumbnail'), $cat, 'thumbnail'),
                'zip'           => $this->saveFile($request->file('zip'), $cat, 'zip'),
                'preview_video' => $this->saveFile($request->file('preview_video'), $cat, 'preview_video'),
                'paid'          => (int) $request->paid,
                'row_order'     => $this->nextOrder(),
            ]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $msg = 'Video template added successfully!';

        return ($request->ajax() || $request->wantsJson())
            ? response()->json(['success' => true, 'message' => $msg])
            : redirect()->route('ngd002.video-templates.index')->with('success', $msg);
    }

    public function update(Request $request, $id)
    {
        $template = Ngd002VideoTemplate::findOrFail($id);

        $request->validate([
            'category_id'   => ['required', 'exists:' . Ngd002VideoTemplateCategory::tableName() . ',id'],
            'thumbnail'     => ['nullable', 'image', 'max:20048'],
            'zip'           => ['nullable', 'file', 'mimes:zip', 'max:512000'],
            'preview_video' => ['nullable', 'file', 'extensions:mp4,mov,webm,avi,mkv,m4v', 'max:512000'],
            'paid'          => ['required', 'in:0,1'],
        ], [
            'thumbnail.image'          => 'The thumbnail must be a valid image file.',
            'zip.mimes'                => 'The template file must be a .zip archive.',
            'preview_video.extensions' => 'The preview video must be mp4, mov, webm, avi, mkv or m4v.',
        ]);

        $oldCategory = $template->category; // may be null if orphaned
        $oldCat      = $oldCategory?->name;
        $newCategory = Ngd002VideoTemplateCategory::findOrFail($request->category_id);
        $newCat      = $newCategory->name;

        DB::beginTransaction();
        try {
            $thumbnail = $template->thumbnail;
            $zip       = $template->zip;
            $preview   = $template->preview_video;

            // If the category changed, move kept files into the new category folder.
            if ($oldCat && $oldCat !== $newCat) {
                $this->moveFile($oldCat, $newCat, 'thumbnail', $thumbnail);
                $this->moveFile($oldCat, $newCat, 'zip', $zip);
                $this->moveFile($oldCat, $newCat, 'preview_video', $preview);
            }

            if ($request->hasFile('thumbnail')) {
                if ($oldCat) {
                    $this->deleteFile($newCat, 'thumbnail', $thumbnail);
                }
                $thumbnail = $this->saveFile($request->file('thumbnail'), $newCat, 'thumbnail');
            }
            if ($request->hasFile('zip')) {
                if ($oldCat) {
                    $this->deleteFile($newCat, 'zip', $zip);
                }
                $zip = $this->saveFile($request->file('zip'), $newCat, 'zip');
            }
            if ($request->hasFile('preview_video')) {
                if ($oldCat) {
                    $this->deleteFile($newCat, 'preview_video', $preview);
                }
                $preview = $this->saveFile($request->file('preview_video'), $newCat, 'preview_video');
            }

            $template->update([
                'category_id'   => $newCategory->id,
                'thumbnail'     => $thumbnail,
                'zip'           => $zip,
                'preview_video' => $preview,
                'paid'          => (int) $request->paid,
                'row_order'     => $this->nextOrder(), // edited row floats to the top
            ]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $msg = 'Video template updated successfully!';

        return ($request->ajax() || $request->wantsJson())
            ? response()->json(['success' => true, 'message' => $msg])
            : redirect()->route('ngd002.video-templates.index')->with('success', $msg);
    }

    /** Save the drag-and-drop order. First in the list gets the highest row_order. */
    public function updateOrder(Request $request)
    {
        $request->validate([
            'order'   => ['required', 'array', 'min:1'],
            'order.*' => ['integer'],
        ]);

        $ids = $request->input('order');
        $n   = count($ids);

        DB::beginTransaction();
        try {
            foreach ($ids as $pos => $tid) {
                Ngd002VideoTemplate::where('id', $tid)->update(['row_order' => $n - $pos]);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return response()->json(['success' => true, 'message' => 'Video template order saved successfully!']);
    }

    public function destroy($id)
    {
        $template = Ngd002VideoTemplate::with('category')->findOrFail($id);
        $cat      = $template->category?->name;

        if ($cat) {
            $this->deleteFile($cat, 'thumbnail', $template->thumbnail);
            $this->deleteFile($cat, 'zip', $template->zip);
            $this->deleteFile($cat, 'preview_video', $template->preview_video);
        }

        $template->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Video template deleted successfully!']);
        }

        return redirect()->route('ngd002.video-templates.index')->with('success', 'Video template deleted successfully!');
    }
}
