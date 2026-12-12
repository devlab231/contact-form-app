<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;

class AdminController extends Controller
{
    public function index(IndexContactRequest $request)
    {
        $validated = $request->validated();

        $query = Contact::with('tags', 'category');

        $categories = Category::select(['id', 'content'])->get();
        $tags = Tag::select(['id', 'name'])->oldest('id')->get();

        $keyword = $validated['keyword'] ?? null;
        $gender = $validated['gender'] ?? null;
        $categoryId = $validated['category_id'] ?? null;
        $date = $validated['date'] ?? null;

        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('first_name', 'LIKE', "%{$keyword}%")
                    ->orWhere('last_name', 'LIKE', "%{$keyword}%")
                    ->orWhere('email', 'LIKE', "%{$keyword}%");
            });
        }

        if (! empty($gender)) {
            $query->where('gender', $gender);
        }

        if (! empty($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        if (! empty($date)) {
            $query->whereDate('created_at', $date);
        }

        $contacts = $query->latest()->paginate(7)->withQueryString();

        return view('admin.index', compact(
            'contacts',
            'categories',
            'tags',
            'keyword',
            'gender',
            'categoryId',
            'date'
        ));
    }

    public function show(Contact $contact)
    {
        return view('admin.show', compact('contact'));
    }

    public function destroy(Contact $contact)
    {
        $contact->delete();

        return redirect('/admin');
    }
}
