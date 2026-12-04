<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Contact;

class AdminController extends Controller
{
    public function index()
    {
        $categories = Category::select(['id', 'content'])->get();
        $contacts = Contact::with('tags', 'category')->orderBy('created_at', 'desc')->paginate(7);

        return view('admin.index', compact('categories', 'contacts'));
    }
}
