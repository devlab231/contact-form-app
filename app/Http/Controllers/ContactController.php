<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Tag;
use App\Models\Contact;
use App\Http\Requests\StoreContactRequest;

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
