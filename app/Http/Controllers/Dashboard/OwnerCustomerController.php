<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\OperationEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OwnerCustomerController extends Controller
{
    public function state(Request $request, int $customer)
    {
        Gate::authorize('customer.manage');
        $data = $request->validate(['version' => ['required', 'integer', 'min:0'], 'state' => ['required', 'in:active,blocked,archived'],
            'password' => ['prohibited'], 'roles' => ['prohibited'], 'store_id' => ['prohibited'], 'email' => ['prohibited'], 'two_factor_secret' => ['prohibited']]);
        $record = DB::transaction(function () use ($request, $data, $customer) {
            $record = User::withTrashed()->whereKey($customer)->whereHas('roles', fn ($q) => $q->where('name', 'customer'))
                ->whereDoesntHave('roles', fn ($q) => $q->where('name', '<>', 'customer'))->lockForUpdate()->firstOrFail();
            $owner = Admin::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($owner->canEnterPortal('owner'), 403);
            Gate::forUser($owner)->authorize('customer.manage');
            $previous = $record->trashed() ? 'archived' : ($record->status === 'active' ? 'active' : 'blocked');
            if ($previous === $data['state']) {
                return $record;
            }
            abort_unless((int) $record->version === (int) $data['version'], 409, 'تغيّر الحساب. راجع حالته قبل المتابعة.');
            $record->version++;
            if ($data['state'] === 'archived') {
                $record->save();
                $record->delete();
            } else {
                if ($record->trashed()) {
                    $record->restore();
                }$record->status = $data['state'] === 'active' ? 'active' : 'inactive';
                $record->save();
            }
            OperationEvent::record('customer:'.$record->id.':'.$record->version, 'customer.state', ['user_id' => $record->id, 'admin_id' => $owner->id, 'previous' => $previous, 'state' => $data['state']]);

            return $record;
        }, 3);

        return response()->json(['customer' => app(OwnerDataController::class)->customerData($record), 'message' => 'حُفظت حالة حساب الزبون وأُبطلت جلساته السابقة.'])->header('Cache-Control', 'no-store');
    }
}
