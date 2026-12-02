<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;

class ContactController extends Controller
{
    public function index()
    {
        $categories = Category::select(['id', 'content'])->get();
        $tags = Tag::select(['id', 'name'])->oldest('id')->get();

        return view('contact.index', compact('categories', 'tags'));
    }

    public function confirm(StoreContactRequest $request)
    {
        $validated = $request->validated();

        Contact::create($validated);

        $category = Category::find($validated['category_id']);

        return view('contact.confirm', compact('validated', 'category'));
    }
}
