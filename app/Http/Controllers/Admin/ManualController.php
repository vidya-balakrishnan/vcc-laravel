<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Actions\Manuals\DeleteManual;
use App\Application\Actions\Manuals\SaveManual;
use App\Domain\Manuals\ManualAudience;
use App\Http\Controllers\Controller;
use App\Http\Requests\Manuals\ManualRequest;
use App\Models\Manual;
use App\Models\ManualCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Manage Manuals (.NET Admin/Manuals, AddManual, EditManual, DeleteManual).
 */
final class ManualController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Manual::class);

        $term = $request->string('q')->trim()->value();
        $audience = ManualAudience::tryFrom($request->integer('audience'));

        $categories = $this->categories()->load(['manuals' => static fn($query) => $query
            ->when($term !== '', static fn($q) => $q->where(static fn($q) => $q->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%")))
            ->when($audience, static fn($q, ManualAudience $selected) => $q->where('type', $selected->value))
            ->orderBy('name')]);

        return view('admin.manuals.index', [
            'categories' => $categories,
            'audiences' => ManualAudience::cases(),
            'filters' => ['q' => $term, 'audience' => $audience],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Manual::class);

        return view('admin.manuals.create', ['manual' => new Manual(['type' => ManualAudience::Internal]), ...$this->formOptions()]);
    }

    public function store(ManualRequest $request, SaveManual $saveManual): RedirectResponse
    {
        $manual = $saveManual->handle($request->toData());

        return redirect()->route('admin.manuals.index')->with('status', "“{$manual->name}” was added.");
    }

    public function edit(Manual $manual): View
    {
        Gate::authorize('update', $manual);

        return view('admin.manuals.edit', ['manual' => $manual, ...$this->formOptions()]);
    }

    public function update(ManualRequest $request, Manual $manual, SaveManual $saveManual): RedirectResponse
    {
        $saveManual->handle($request->toData(), $manual);

        return redirect()->route('admin.manuals.index')->with('status', 'Changes saved.');
    }

    public function destroy(Manual $manual, DeleteManual $deleteManual): RedirectResponse
    {
        Gate::authorize('delete', $manual);

        $deleteManual->handle($manual);

        return redirect()->route('admin.manuals.index')->with('status', "“{$manual->name}” was deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return ['categories' => $this->categories(), 'audiences' => ManualAudience::cases()];
    }

    /**
     * @return Collection<int, ManualCategory>
     */
    private function categories(): Collection
    {
        return ManualCategory::query()->orderByRaw('sort IS NULL')->orderBy('sort')->orderBy('anID')->get();
    }
}
