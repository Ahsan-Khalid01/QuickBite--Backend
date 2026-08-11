<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(Category::orderBy('name')->get());
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);
        $request->validate(['name' => 'required|string|max:100|unique:categories,name']);
        $category = Category::create($request->only('name'));
        return response()->json($category, 201);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $category = Category::findOrFail($id);
        $request->validate(['name' => 'required|string|max:100']);
        $category->update($request->only('name'));
        return response()->json($category);
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        Category::findOrFail($id)->delete();
        return response()->json(['message' => 'Category deleted']);
    }

    private function authorizeAdmin(Request $request)
    {
        if (!$request->user() || !$request->user()->is_admin) {
            abort(403, 'Admins only');
        }
    }
}