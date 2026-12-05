<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        if ($request->anyFilled([
            'keyword',
            'gender',
            'category_id',
            'date',
        ])) {
            return $this->IndexContactRequest($request);
        }

        $categories = Category::select(['id', 'content'])->get();
        $contacts = Contact::with('tags', 'category')->orderBy('created_at', 'desc')->paginate(7);
        $tags = Tag::select(['id', 'name'])->oldest('id')->get();

        return view('admin.index', compact('categories', 'contacts', 'tags'));
    }

    public function IndexContactRequest(Request $request)
    {
        $query = Contact::with('category');
        $categories = Category::select(['id', 'content'])->get();
        $keyword = $request->input('keyword');
        $gender = $request->input('gender');
        $categoryId = $request->input('category_id');
        $date = $request->input('date');

        if (! empty($keyword)) {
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

        return view('admin.index', compact('contacts', 'categories', 'keyword', 'gender', 'categoryId', 'date'));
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
