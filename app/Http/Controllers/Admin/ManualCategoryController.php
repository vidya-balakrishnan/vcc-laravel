<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Actions\Manuals\ManageCategories;
use App\Exceptions\CategoryInUseException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Manuals\ManualCategoryRequest;
use App\Models\ManualCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Manual categories (.NET ManualCategories, Add/EditManualCategory, sortManualCategories).
 */
final class ManualCategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ManualCategory::class);

        return view('admin.manuals.categories', [
            'categories' => ManualCategory::query()->withCount('manuals')->orderByRaw('sort IS NULL')->orderBy('sort')->orderBy('anID')->get(),
        ]);
    }

    public function store(ManualCategoryRequest $request, ManageCategories $categories): RedirectResponse
    {
        $category = $categories->handle($request->name());

        return redirect()->route('admin.manual-categories.index')->with('status', "Category “{$category->catName}” was added.");
    }

    public function update(ManualCategoryRequest $request, ManualCategory $manualCategory): RedirectResponse
    {
        $manualCategory->update(['catName' => $request->name()]);

        return redirect()->route('admin.manual-categories.index')->with('status', 'Category renamed.');
    }

    public function destroy(ManualCategory $manualCategory, ManageCategories $categories): RedirectResponse
    {
        Gate::authorize('delete', $manualCategory);

        try {
            $categories->delete($manualCategory);
        } catch (CategoryInUseException $e) {
            return back()->withErrors(['category' => $e->getMessage()]);
        }

        return redirect()->route('admin.manual-categories.index')->with('status', "Category “{$manualCategory->catName}” was deleted.");
    }
}
