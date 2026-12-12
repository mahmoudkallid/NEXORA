<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CustomerProfileController extends Controller
{
    public function update(Request $request)
    {
        Gate::authorize('customer.account');
        $user = $request->user();
        $user->update($this->validated($request));

        return response()->json([
            'message' => 'تم حفظ معلومات الحساب.',
            'user' => $user->only(['id', 'name', 'email', 'phone', 'city', 'area', 'addresses']),
        ])->header('Cache-Control', 'no-store');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'area' => ['sometimes', 'nullable', 'string', 'max:100'],
            'addresses' => ['sometimes', 'array', 'max:10', 'list'],
            'addresses.*' => ['required', 'string', 'min:4', 'max:160', 'distinct'],
        ]);
    }
}
