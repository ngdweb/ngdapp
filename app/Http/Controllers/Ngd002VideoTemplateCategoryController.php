<?php

namespace App\Http\Controllers;

use App\Models\Ngd002VideoTemplateCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class Ngd002VideoTemplateCategoryController extends Controller
{
    /** Per-app video-template storage base. */
    private function base(): string
    {
        return 'upload/ngd002/video-template';
    }

    private function thumbDir(string $name): string
    {
        return public_path($this->base() . '/' . $name . '/category-thumbnail-image');
    }

    public function index()
    {
        $query = Ngd002VideoTemplateCategory::orderBy('row_order', 'desc')->orderBy('id', 'desc');

        if ($search = request('search')) {
            $query->where('name', 'like', "%{$search}%");
        }
        if (request('status_filter') !== null && request('status_filter') !== '') {
            $query->where('is_active', request('status_filter'));
        }

        $perPage = request('per_page', 10);
        $categories = $query->paginate($perPage)->appends([
            'search'        => request('search'),
            'per_page'      => $perPage,
            'status_filter' => request('status_filter'),
        ]);

        $allCategories = Ngd002VideoTemplateCategory::orderBy('row_order', 'desc')->orderBy('id', 'desc')->get();

        if (request()->ajax()) {
            $view = view('ngd002.video-template-categories.index', compact('categories', 'allCategories'))->renderSections();

            return response()->json([
                'table'      => $view['table'],
                'pagination' => $view['pagination'],
                'total'      => $categories->total(),
            ]);
        }

        return view('ngd002.video-template-categories.index', compact('categories', 'allCategories'));
    }

    /** Save the drag-and-drop sequence (top = first = highest row_order). */
    public function updateOrder(Request $request)
    {
        $request->validate([
            'order'   => 'required|array|min:1',
            'order.*' => 'integer|exists:' . Ngd002VideoTemplateCategory::tableName() . ',id',
        ]);

        $ids = $request->input('order');
        $n   = count($ids);

        DB::transaction(function () use ($ids, $n) {
            foreach ($ids as $i => $id) {
                Ngd002VideoTemplateCategory::where('id', $id)->update(['row_order' => $n - $i]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Order saved successfully!']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'      => ['required', 'string', 'max:255', Rule::unique(Ngd002VideoTemplateCategory::tableName(), 'name')],
            'image'     => 'required|image|max:20048',
            'is_active' => 'nullable|in:0,1',
        ], [
            'image.image'    => 'The category image must be a valid image file.',
            'image.required' => 'A category image is required.',
        ]);

        $dest = $this->thumbDir($request->name);
        if (! File::exists($dest)) {
            File::makeDirectory($dest, 0777, true, true);
        }
        $file = $request->file('image');
        $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)
            . '_' . time() . '.' . $file->getClientOriginalExtension();
        $file->move($dest, $fileName);

        Ngd002VideoTemplateCategory::create([
            'name'      => $request->name,
            'image'     => $fileName,
            'is_active' => $request->is_active ?? 1,
            'row_order' => (int) (Ngd002VideoTemplateCategory::max('row_order') ?? 0) + 1, // newest first
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Video template category added successfully!']);
        }

        return redirect()->route('ngd002.video-template-categories.index')
            ->with('success', 'Video template category added successfully!');
    }

    public function update(Request $request, $id)
    {
        $category = Ngd002VideoTemplateCategory::findOrFail($id);

        $request->validate([
            'name'      => ['required', 'string', 'max:255', Rule::unique(Ngd002VideoTemplateCategory::tableName(), 'name')->ignore($id)],
            'image'     => 'nullable|image|max:20048',
            'is_active' => 'required|in:0,1',
        ], [
            'image.image' => 'The category image must be a valid image file.',
        ]);

        $oldName = $category->name;
        $newName = $request->name;
        $path    = $category->image;

        // Rename the whole category folder when the name changes (keeps every
        // template's zip / thumbnail / preview_video under the new name).
        if ($oldName !== $newName) {
            $oldFolder = public_path($this->base() . "/{$oldName}");
            $newFolder = public_path($this->base() . "/{$newName}");
            if (File::exists($oldFolder)) {
                if (! File::exists($newFolder)) {
                    File::move($oldFolder, $newFolder);
                } else {
                    File::copyDirectory($oldFolder, $newFolder);
                    File::deleteDirectory($oldFolder);
                }
            }
        }

        if ($request->hasFile('image')) {
            $dest = $this->thumbDir($newName);
            if (! File::exists($dest)) {
                File::makeDirectory($dest, 0777, true, true);
            }
            if ($path && File::exists($dest . '/' . $path)) {
                File::delete($dest . '/' . $path);
            }
            $file = $request->file('image');
            $path = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)
                . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dest, $path);
        }

        $category->update([
            'name'      => $newName,
            'image'     => $path,
            'is_active' => $request->is_active,
        ]);

        $params = array_filter([
            'page'          => $request->input('page') > 1 ? $request->input('page') : null,
            'search'        => $request->input('search'),
            'status_filter' => $request->input('status_filter'),
            'per_page'      => $request->input('per_page'),
        ]);
        $redirectUrl = route('ngd002.video-template-categories.index', $params);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Video template category updated successfully!',
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect()->to($redirectUrl)
            ->with('success', 'Video template category updated successfully!');
    }

    public function destroy($id)
    {
        $category = Ngd002VideoTemplateCategory::findOrFail($id);

        $folder = public_path($this->base() . '/' . $category->name);
        if (File::exists($folder)) {
            File::deleteDirectory($folder);
        }

        $category->delete(); // cascade removes its video template rows

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Video template category deleted successfully!']);
        }

        $total    = Ngd002VideoTemplateCategory::count();
        $perPage  = (int) request('per_page', 10);
        $lastPage = (int) max(1, ceil($total / $perPage));
        $page     = (int) request('page', 1);
        if ($page > $lastPage) {
            $page = $lastPage;
        }

        return redirect()->route('ngd002.video-template-categories.index', array_filter([
            'page'          => $page > 1 ? $page : null,
            'search'        => request('search'),
            'status_filter' => request('status_filter'),
            'per_page'      => request('per_page'),
        ]))->with('success', 'Video template category deleted successfully!');
    }

    public function toggleStatus($id)
    {
        $category = Ngd002VideoTemplateCategory::findOrFail($id);
        $category->is_active = $category->is_active ? 0 : 1;
        $category->save();

        return response()->json(['status' => $category->is_active]);
    }
}
