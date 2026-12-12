<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Mall;
use App\Models\Offer;
use App\Models\OperationEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OfferReviewController extends Controller
{
    public function store(Request $request, string $offer)
    {
        Gate::authorize('offer.review');
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'decision' => ['required', 'in:approved,rejected,stopped'],
            'reason' => [Rule::requiredIf($request->input('decision') !== 'approved'), 'nullable', 'string', 'max:1000'],
            'mall_id' => ['prohibited'], 'store_id' => ['prohibited'], 'admin_id' => ['prohibited'], 'value' => ['prohibited']]);
        $replayed = DB::transaction(function () use ($request, $offer, $data) {
            $mall = Mall::whereKey($request->user()->mall_id)->lockForUpdate()->firstOrFail();
            $actor = Admin::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->canEnterPortal('admin') && $actor->mall_id === $mall->id && $mall->status === 'active'
                && $actor->version === (int) $request->session()->get('nexora.admin.version', 0), 403);
            Gate::forUser($actor)->authorize('offer.review');
            $record = Offer::where('mall_id', $mall->id)->where('reference', $offer)->lockForUpdate()->firstOrFail();
            $reason = $data['reason'] ?? '';
            if ($record->decision === $data['decision'] && $record->reason === $reason && $record->reviewed_version === $record->content_version) {
                return true;
            }
            abort_unless($record->version === (int) $data['version'], 409, 'غيّر التاجر العرض أو سبق مراجعته. راجع أحدث التفاصيل.');
            $record->decision = $data['decision'];
            $record->reason = $reason;
            $record->reviewed_version = $record->content_version;
            $record->requires_review = false;
            $record->version++;
            $record->save();
            $record->reviews()->create(['content_version' => $record->content_version, 'decision' => $record->decision, 'reason' => $reason, 'admin_id' => $actor->id, 'actor_name' => $actor->name]);
            $product = $record->product()->lockForUpdate()->firstOrFail();
            $product->version++;
            $product->save();
            OperationEvent::record('offer:'.$record->id.':review:'.$record->version, 'offer.reviewed', ['offer_id' => $record->id]);

            return false;
        }, 3);

        return response()->json(['message' => 'حُفظ قرار مراجعة العرض.', 'replayed' => $replayed])->header('Cache-Control', 'no-store');
    }
}
