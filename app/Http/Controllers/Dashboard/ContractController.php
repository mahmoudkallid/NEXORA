<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\CommissionRate;
use App\Models\Mall;
use App\Models\Order;
use App\Models\Store;
use App\Models\StoreContract;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContractController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('contract.manage');

        return response()->json(['contracts' => $this->rows($request->user()->mall_id)])->header('Cache-Control', 'no-store');
    }

    public function rows(int $mallId): object
    {
        return (object) StoreContract::where('mall_id', $mallId)->with(['revisions', 'renewedFrom'])->orderBy('id')->get()
            ->mapWithKeys(fn ($contract) => [$contract->reference => $contract->data()])->all();
    }

    public function create(Request $request)
    {
        return $this->form($request);
    }

    public function edit(Request $request, string $contract)
    {
        return $this->form($request, $contract);
    }

    public function renewal(Request $request, string $contract)
    {
        return $this->form($request, $contract, true);
    }

    protected function form(Request $request, ?string $reference = null, bool $renew = false)
    {
        Gate::authorize('contract.manage');
        $mallId = $request->user()->mall_id;
        $contract = $reference ? StoreContract::where('mall_id', $mallId)->where('reference', $reference)->with('revisions', 'store')->firstOrFail() : null;
        $revision = $contract?->revisions->last();
        $today = now()->timezone(config('finance.timezone'))->toDateString();
        $start = $renew ? max($today, Carbon::parse($revision->ends_on)->addDay()->toDateString()) : ($revision?->starts_on ?? $today);
        $default = $request->user()->mall->commissionRates()->latest('id')->first()?->basis_points ?? config('finance.default_commission_basis_points');

        return response()->json(['html' => view('dashboard.pages.contracts._form', [
            'contract' => $contract, 'renew' => $renew, 'start' => $start, 'end' => $renew ? '' : ($revision?->ends_on ?? ''),
            'rate' => CommissionRate::percent($revision?->basis_points ?? $default), 'note' => $revision?->note ?? '', 'token' => (string) Str::uuid(),
            'stores' => Store::where('mall_id', $mallId)->orderBy('id')->pluck('name', 'id'),
        ])->render()])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        return $this->save($request);
    }

    public function update(Request $request, string $contract)
    {
        return $this->save($request, $contract);
    }

    public function renew(Request $request, string $contract)
    {
        return $this->save($request, $contract, true);
    }

    protected function save(Request $request, ?string $reference = null, bool $renew = false)
    {
        Gate::authorize('contract.manage');
        $data = $this->validated($request, $reference, $renew);
        [$contract, $replayed] = DB::transaction(function () use ($request, $data, $reference, $renew) {
            [$mall, $actor] = $this->manager($request);
            $current = $reference ? StoreContract::where('mall_id', $mall->id)->where('reference', $reference)->lockForUpdate()->with('revisions')->firstOrFail() : null;
            $store = Store::where('mall_id', $mall->id)->whereKey($current?->store_id ?? $data['store'])->lockForUpdate()->firstOrFail();
            $hash = hash('sha256', json_encode([$actor->id, $store->id, $reference, $renew, $data['start'], $data['end'], Order::cents((string) $data['rate']), $data['note'] ?? ''], JSON_THROW_ON_ERROR));
            if (! $reference || $renew) {
                $existing = $mall->contracts()->where('creation_token', $data['token'])->first();
                if ($existing) {
                    abort_unless(hash_equals($existing->request_hash, $hash), 409, 'مفتاح الحفظ مرتبط ببيانات مختلفة.');

                    return [$existing, true];
                }
            }
            if ($current) {
                abort_unless($current->version === (int) $data['version'], 409, 'تغيّر العقد. أعد فتحه قبل الحفظ.');
            }
            foreach ($mall->contracts()->where('store_id', $store->id)->with('revisions')->get() as $other) {
                if (! $renew && $current?->id === $other->id) {
                    continue;
                }
                $term = $other->revisions->last();
                if ($term && ! $term->paused && $data['start'] <= $term->ends_on && $data['end'] >= $term->starts_on) {
                    throw ValidationException::withMessages(['end' => 'يوجد عقد آخر لهذا المتجر يغطي هذه الفترة.']);
                }
            }
            $contract = $current && ! $renew ? $current : $mall->contracts()->create(['reference' => 'CT-'.Str::ulid(), 'store_id' => $store->id,
                'renewed_from_id' => $renew ? $current->id : null, 'creation_token' => $data['token'], 'request_hash' => $hash]);
            $contract->revisions()->create(['starts_on' => $data['start'], 'ends_on' => $data['end'], 'basis_points' => Order::cents((string) $data['rate']),
                'paused' => false, 'action' => $renew ? 'renew' : ($current ? 'edit' : 'create'), 'note' => $data['note'] ?? '',
                'effective_at' => now(), 'admin_id' => $actor->id, 'actor_name' => $actor->name]);
            if ($current && ! $renew) {
                $contract->version++;
                $contract->save();
            }
            $mall->finance_version++;
            $mall->save();

            return [$contract, false];
        }, 3);

        return response()->json(['contract' => $contract->load('revisions', 'renewedFrom')->data(), 'replayed' => $replayed,
            'message' => $replayed ? 'العقد محفوظ مسبقًا.' : 'حُفظ العقد للطلبات الجديدة.'])->header('Cache-Control', 'no-store');
    }

    public function stop(Request $request, string $contract)
    {
        Gate::authorize('contract.manage');
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'mall_id' => ['prohibited'], 'store_id' => ['prohibited'], 'history' => ['prohibited']]);
        $replayed = DB::transaction(function () use ($request, $contract, $data) {
            [$mall, $actor] = $this->manager($request);
            $record = $mall->contracts()->where('reference', $contract)->with('revisions')->lockForUpdate()->firstOrFail();
            $term = $record->revisions->last();
            if ($term->paused) {
                return true;
            }
            abort_unless($record->version === (int) $data['version'], 409, 'تغيّر العقد. أعد فتحه.');
            $record->revisions()->create(['starts_on' => $term->starts_on, 'ends_on' => $term->ends_on, 'basis_points' => $term->basis_points,
                'paused' => true, 'action' => 'stop', 'note' => $term->note, 'effective_at' => now(), 'admin_id' => $actor->id, 'actor_name' => $actor->name]);
            $record->version++;
            $record->save();
            $mall->finance_version++;
            $mall->save();

            return false;
        }, 3);

        return response()->json(['replayed' => $replayed, 'message' => 'أُوقف العقد للطلبات الجديدة؛ النسب المحفوظة لم تتغير.'])->header('Cache-Control', 'no-store');
    }

    protected function manager(Request $request): array
    {
        $mall = Mall::whereKey($request->user()->mall_id)->lockForUpdate()->firstOrFail();
        $actor = Admin::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
        abort_unless($mall->status === 'active' && $actor->mall_id === $mall->id && $actor->canEnterPortal('admin')
            && $actor->version === (int) $request->session()->get('nexora.admin.version', 0), 403);
        Gate::forUser($actor)->authorize('contract.manage');

        return [$mall, $actor];
    }

    protected function validated(Request $request, ?string $reference, bool $renew): array
    {
        return $request->validate([
            'store' => $reference ? ['prohibited'] : ['required', 'integer', 'min:1'],
            'token' => ! $reference || $renew ? ['required', 'uuid'] : ['prohibited'],
            'version' => $reference ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'start' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start', 'before_or_equal:2100-12-31'],
            'rate' => ['required', 'regex:/^\d{1,3}(?:\.\d{1,2})?$/D', 'numeric', 'between:0,100'],
            'note' => ['nullable', 'string', 'max:1500'], 'mall_id' => ['prohibited'], 'store_id' => ['prohibited'],
            'admin_id' => ['prohibited'], 'history' => ['prohibited'], 'effective_at' => ['prohibited'], 'paused' => ['prohibited'],
        ]);
    }
}
