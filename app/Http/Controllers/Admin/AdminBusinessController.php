<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminBusinessController extends Controller
{
    /**
     * Display a paginated list of registered businesses.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');

        $query = Business::with('creator')->withCount('members');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('gstin', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $businesses = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        return view('admin.businesses.index', compact('businesses', 'search'));
    }

    /**
     * Show detailed business information and membership list.
     */
    public function show(string $id): View
    {
        $business = Business::with(['creator', 'members.user'])->findOrFail($id);

        return view('admin.businesses.show', compact('business'));
    }
}
