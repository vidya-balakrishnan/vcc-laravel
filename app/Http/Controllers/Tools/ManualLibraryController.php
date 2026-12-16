<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tools;

use App\Domain\Manuals\ManualAudience;
use App\Http\Controllers\Controller;
use App\Models\ManualCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manuals the signed-in account may read, by category (.NET Tools/Manuals).
 */
final class ManualLibraryController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $audiences = array_map(static fn(ManualAudience $audience): int => $audience->value, ManualAudience::visibleTo($user->type));

        $categories = ManualCategory::query()
            ->with(['manuals' => static fn(HasMany $query) => $query->whereIn('type', $audiences)->orderBy('name')])
            ->orderByRaw('sort IS NULL')->orderBy('sort')->orderBy('anID')
            ->get()
            ->filter(static fn(ManualCategory $category): bool => $category->manuals->isNotEmpty());

        return view('tools.manuals', ['categories' => $categories]);
    }
}
