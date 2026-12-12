<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Floor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FloorController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('store.view');
        $mall = $request->user()->mall;
        abort_unless($mall, 403, 'الحساب غير مرتبط بمول.');

        return response()->json(['floors' => $mall->floors()->orderBy('id')->get()->map->managerData()])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        Gate::authorize('store.create');

        return $this->save($request, new Floor);
    }

    public function update(Request $request, int $floor)
    {
        Gate::authorize('store.update');
        $mall = $request->user()->mall;
        abort_unless($mall, 403, 'الحساب غير مرتبط بمول.');

        return $this->save($request, $mall->floors()->findOrFail($floor));
    }

    protected function validated(Request $request, ?Floor $floor = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('floors')->where('mall_id', $request->user()->mall_id)->ignore($floor)],
            'capacity' => ['required', 'integer', 'min:0', 'max:10000'],
            'version' => [$floor?->exists ? 'required' : 'prohibited', 'integer', 'min:0'],
            'mall_id' => ['prohibited'], 'id' => ['prohibited'],
        ], ['name.unique' => 'يوجد طابق بهذا الاسم في المول نفسه.']);
    }

    protected function save(Request $request, Floor $floor)
    {
        $creating = ! $floor->exists;
        $mall = $request->user()->mall;
        abort_unless($mall, 403, 'الحساب غير مرتبط بمول.');
        $floor = DB::transaction(function () use ($request, $floor, $mall, $creating) {
            // Serialize writes within a mall, including capacity checks in StoreController.
            $mall = $mall->newQuery()->lockForUpdate()->findOrFail($mall->id);
            abort_unless($mall->status === 'active', 403, 'المول موقوف.');
            if (! $creating) {
                $floor = $mall->floors()->lockForUpdate()->findOrFail($floor->id);
            }
            $data = $this->validated($request, $creating ? null : $floor);
            abort_if(! $creating && $floor->version !== (int) $data['version'], 409, 'تغيرت بيانات الطابق. حدّث الصفحة قبل التعديل.');
            $occupied = $creating ? 0 : $floor->stores()->where('status', 'active')->count();
            if ($data['capacity'] && $data['capacity'] < $occupied) {
                throw ValidationException::withMessages(['capacity' => 'السعة أقل من عدد المتاجر النشطة في الطابق.']);
            }
            $floor->fill(['name' => $data['name'], 'capacity' => $data['capacity'], 'mall_id' => $mall->id]);
            $floor->version = $creating ? 1 : $floor->version + 1;
            $floor->save();

            return $floor;
        });

        return response()->json(['floor' => $floor->managerData()], $creating ? 201 : 200);
    }
}
