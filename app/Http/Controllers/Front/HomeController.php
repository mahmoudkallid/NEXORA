<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Mall;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $request->session()->forget('nexora.browsing_mall');

        return response()->view('front.pages.index', [
            'publicCatalog' => Mall::catalogData(preview: true),
            'categories' => Category::visible()->get(),
        ])->header('Cache-Control', 'no-store');
    }
}
