<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('wallet.view');

        return response()->json(['wallet' => $request->user()->store->walletData()])->header('Cache-Control', 'no-store');
    }
}
