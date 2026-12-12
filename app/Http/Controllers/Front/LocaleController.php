<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate(['locale' => ['required', 'in:ar,en']]);
        $request->session()->put('locale', $data['locale']);

        return response()->json(['locale' => $data['locale']])->cookie('locale', $data['locale'], 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax');
    }
}
