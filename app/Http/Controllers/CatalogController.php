<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpsertCatalogRequest;
use App\Models\Category;
use App\Models\Color;
use App\Models\Size;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    private const TYPES = ['categories', 'subcategories', 'colors', 'sizes'];

    public function index(string $type): Response
    {
        $this->ensureType($type);

        [$items, $component] = match ($type) {
            'categories' => [Category::query()->withCount('subcategories')->orderBy('name')->get(), 'Categories/Index'],
            'subcategories' => [Subcategory::query()->with('category:id,name')->orderBy('name')->get(), 'Subcategories/Index'],
            'colors' => [Color::query()->orderBy('name')->get(), 'Colors/Index'],
            'sizes' => [Size::query()->orderBy('sort_order')->orderBy('eu_size')->get(), 'Sizes/Index'],
        };

        return Inertia::render($component, [
            'items' => $items,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(UpsertCatalogRequest $request, string $type): RedirectResponse
    {
        $this->ensureType($type);
        $this->modelClass($type)::query()->create($request->validated());

        return back()->with('success', ucfirst($type).' entry created.');
    }

    public function update(UpsertCatalogRequest $request, int $record): RedirectResponse
    {
        $type = (string) $request->route('type');
        $this->ensureType($type);
        $this->modelClass($type)::query()->findOrFail($record)->update($request->validated());

        return back()->with('success', ucfirst($type).' entry updated.');
    }

    public function destroy(int $record): RedirectResponse
    {
        $type = (string) request()->route('type');
        $this->ensureType($type);
        $model = $this->modelClass($type)::query()->findOrFail($record);

        if ($this->hasDependents($type, $model)) {
            throw ValidationException::withMessages([
                'record' => 'This entry is in use and cannot be deleted.',
            ]);
        }

        $model->delete();

        return back()->with('success', ucfirst($type).' entry deleted.');
    }

    /**
     * @return class-string<Model>
     */
    private function modelClass(string $type): string
    {
        return match ($type) {
            'categories' => Category::class,
            'subcategories' => Subcategory::class,
            'colors' => Color::class,
            'sizes' => Size::class,
            default => abort(404),
        };
    }

    private function ensureType(string $type): void
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
    }

    private function hasDependents(string $type, Model $model): bool
    {
        return match ($type) {
            'categories' => $model->subcategories()->exists() || $model->products()->exists(),
            'subcategories' => $model->products()->exists(),
            'colors', 'sizes' => $model->productVariants()->exists(),
            default => false,
        };
    }
}
