<?php

namespace App\Http\Controllers;

use App\Models\Ngd002Greeting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class Ngd002GreetingController extends Controller
{
    /** All greeting images live in one flat folder (webp only). */
    private function dir(): string
    {
        return public_path('upload/ngd002/greeting');
    }

    /** Save an uploaded file under a guaranteed-unique, timestamped name. */
    private function saveFile($file): string
    {
        $dest = $this->dir();
        if (! File::exists($dest)) {
            File::makeDirectory($dest, 0777, true, true);
        }

        $base = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext  = $file->getClientOriginalExtension() ?: 'webp';

        do {
            $name = $base . '_' . (int) (microtime(true) * 1000) . '_' . random_int(1000, 9999) . '.' . $ext;
        } while (File::exists($dest . '/' . $name));

        $file->move($dest, $name);

        return $name;
    }

    private function deleteFile(?string $name): void
    {
        if (! empty($name) && File::exists($this->dir() . '/' . $name)) {
            File::delete($this->dir() . '/' . $name);
        }
    }

    /** Next sort_index so freshly touched images float to the top (shown first). */
    private function nextSortIndex(): int
    {
        return (int) (Ngd002Greeting::max('sort_index') ?? -1) + 1;
    }

    public function index()
    {
        // Flat gallery: newest / last-edited first. Shown all on one page so the
        // drag-reorder stays globally correct (no cross-page index clashes).
        $greetings = Ngd002Greeting::orderBy('sort_index', 'desc')->orderBy('id', 'desc')->get();

        if (request()->ajax()) {
            $view = view('ngd002.greetings.index', compact('greetings'))->renderSections();

            return response()->json([
                'grid'  => $view['grid'] ?? '',
                'total' => $greetings->count(),
            ]);
        }

        return view('ngd002.greetings.index', compact('greetings'));
    }

    /** Bulk add: many webp images in one submit. The last one uploaded shows first. */
    public function store(Request $request)
    {
        $request->validate([
            'images'   => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'image', 'mimes:webp', 'max:20048'],
        ], [
            'images.required' => 'Select at least one greeting image.',
            'images.*.mimes'  => 'Only .webp images are allowed.',
            'images.*.image'  => 'Only .webp images are allowed.',
        ]);

        DB::beginTransaction();
        try {
            // Files arrive in the sequence the user arranged in the modal: the first
            // one should show first. The whole new batch sits above older greetings,
            // so the first uploaded gets the highest sort_index in the batch.
            $files = array_values($request->file('images', []));
            $base  = $this->nextSortIndex();
            $n     = count($files);
            foreach ($files as $i => $file) {
                Ngd002Greeting::create([
                    'image_path' => $this->saveFile($file),
                    'status'     => 1,
                    'sort_index' => $base + ($n - 1 - $i),
                ]);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $msg = 'Greeting image(s) added successfully!';

        return ($request->ajax() || $request->wantsJson())
            ? response()->json(['success' => true, 'message' => $msg])
            : redirect()->route('ngd002.greetings.index')->with('success', $msg);
    }

    /** Edit: replace one image's file. The edited image floats to the top (shown first). */
    public function update(Request $request, $id)
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:webp', 'max:20048'],
        ], [
            'image.mimes' => 'Only .webp images are allowed.',
            'image.image' => 'Only .webp images are allowed.',
        ]);

        $greeting = Ngd002Greeting::findOrFail($id);

        DB::beginTransaction();
        try {
            $this->deleteFile($greeting->image_path);
            $greeting->update([
                'image_path' => $this->saveFile($request->file('image')),
                'sort_index' => $this->nextSortIndex(),
            ]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $msg = 'Greeting image updated successfully!';

        return ($request->ajax() || $request->wantsJson())
            ? response()->json(['success' => true, 'message' => $msg])
            : redirect()->route('ngd002.greetings.index')->with('success', $msg);
    }

    /** Show / hide a greeting without deleting it. */
    public function toggleStatus($id)
    {
        $greeting = Ngd002Greeting::findOrFail($id);
        $greeting->update(['status' => $greeting->status ? 0 : 1]);

        return response()->json(['success' => true, 'status' => $greeting->status]);
    }

    /** Save the drag-and-drop order. First in the list gets the highest sort_index. */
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
            foreach ($ids as $pos => $gid) {
                Ngd002Greeting::where('id', $gid)->update(['sort_index' => $n - 1 - $pos]);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return response()->json(['success' => true, 'message' => 'Greeting order saved successfully!']);
    }

    public function destroy($id)
    {
        $greeting = Ngd002Greeting::findOrFail($id);
        $this->deleteFile($greeting->image_path);
        $greeting->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Greeting image deleted successfully!']);
        }

        return redirect()->route('ngd002.greetings.index')->with('success', 'Greeting image deleted successfully!');
    }
}
