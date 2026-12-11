<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DietaryTag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDietaryTagController extends Controller
{
    public function index(): View
    {
        return view('admin.dietary-tags.index', [
            'adminTitle' => 'Dietary Tags',
            'tags' => DietaryTag::withCount('products')->orderBy('tag_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tag_name' => 'required|string|max:60|unique:dietary_tags,tag_name',
        ]);

        DietaryTag::create(['tag_name' => trim($validated['tag_name'])]);

        return redirect()->route('admin.dietary-tags.index')
            ->with('success', 'Dietary tag created successfully.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $tag = DietaryTag::findOrFail($id);

        $validated = $request->validate([
            'tag_name' => 'required|string|max:60|unique:dietary_tags,tag_name,' . $id . ',tag_id',
        ]);

        $tag->update(['tag_name' => trim($validated['tag_name'])]);

        return redirect()->route('admin.dietary-tags.index')
            ->with('success', 'Dietary tag updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        // Removing a tag also removes it from every product (cascade on the pivot table).
        DietaryTag::findOrFail($id)->delete();

        return redirect()->route('admin.dietary-tags.index')
            ->with('success', 'Dietary tag deleted successfully.');
    }
}
