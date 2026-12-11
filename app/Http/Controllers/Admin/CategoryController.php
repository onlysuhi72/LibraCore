<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Categories/Index', [
            'categories' => Category::withCount('books')->orderBy('name')->get(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        $this->activity->log($request->user(), 'category.created', "Added the category \"{$category->name}\".", $category);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Category \"{$category->name}\" added.",
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        $this->activity->log($request->user(), 'category.updated', "Updated the category \"{$category->name}\".", $category);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Category \"{$category->name}\" updated.",
        ]);
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        $this->activity->log($request->user(), 'category.deleted', "Removed the category \"{$name}\".");

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Category \"{$name}\" removed.",
        ]);
    }
}
