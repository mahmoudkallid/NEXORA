<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MallController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('mall.view');

        return response()->json(Mall::accessibleTo($request->user())->withCount('stores')->paginate(10));
    }
}
