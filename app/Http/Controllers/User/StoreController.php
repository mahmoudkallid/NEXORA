<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StoreController extends Controller
{
    public function show(Request $request, int $store)
    {
        Gate::authorize('store.view');

        return response()->json(Store::accessibleTo($request->user())->with('mall')->findOrFail($store));
    }
}
