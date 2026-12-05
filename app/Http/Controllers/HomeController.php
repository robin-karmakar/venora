<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::all();

        $featured = Product::active()
            ->with('images')
            ->where('is_featured', true)
            ->latest()
            ->take(4)
            ->get();

        $newArrivals = Product::active()
            ->with('images')
            ->latest()
            ->take(4)
            ->get();

        return view('home', compact('categories', 'featured', 'newArrivals'));
    }
}