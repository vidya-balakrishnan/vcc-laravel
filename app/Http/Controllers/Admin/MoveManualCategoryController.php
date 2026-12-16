<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Actions\Manuals\ManageCategories;
use App\Http\Controllers\Controller;
use App\Models\ManualCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Moves a category one place up or down (replaces the .NET drag-and-drop sortManualCategories).
 */
final class MoveManualCategoryController extends Controller
{
    public function __invoke(Request $request, ManualCategory $manualCategory, ManageCategories $categories): RedirectResponse
    {
        Gate::authorize('update', $manualCategory);

        $categories->move($manualCategory, $request->string('direction')->value() === 'up' ? 'up' : 'down');

        return redirect()->route('admin.manual-categories.index');
    }
}
