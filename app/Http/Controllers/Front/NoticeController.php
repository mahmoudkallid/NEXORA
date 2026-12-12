<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\PortalNotice;
use Illuminate\Http\Request;

class NoticeController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1'], 'version' => ['nullable', 'string', 'size:64']]);
        $portal = $request->route('noticePortal');
        $query = PortalNotice::visibleTo($request, $portal);
        $latest = (int) (clone $query)->max('id');
        $unread = (clone $query)->whereNull('read_at')->count();
        $version = hash('sha256', json_encode([$latest, $unread, (clone $query)->count()], JSON_THROW_ON_ERROR));
        if (! isset($data['before']) && ($data['version'] ?? '') === $version) {
            return response()->json(['unchanged' => true, 'version' => $version, 'unread' => $unread, 'cursor' => $latest])->header('Cache-Control', 'no-store');
        }
        $items = (clone $query)->when($data['before'] ?? null, fn ($q, $id) => $q->where('id', '<', $id))->latest('id')->limit(51)->get();
        $more = $items->count() > 50;
        $items = $items->take(50);

        return response()->json(['items' => $items->map->data()->all(), 'version' => $version, 'unread' => $unread, 'cursor' => $latest,
            'moreBefore' => $more ? $items->last()->id : null])->header('Cache-Control', 'no-store');
    }

    public function read(Request $request, int $notice)
    {
        $request->validate(['recipient_id' => ['prohibited'], 'user_id' => ['prohibited'], 'mall_id' => ['prohibited']]);
        $record = PortalNotice::visibleTo($request, $request->route('noticePortal'))->whereKey($notice)->firstOrFail();
        PortalNotice::whereKey($record->id)->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);

        return response()->json(['message' => 'قُرئ الإشعار.'])->header('Cache-Control', 'no-store');
    }

    public function readAll(Request $request)
    {
        $data = $request->validate(['cursor' => ['required', 'integer', 'min:0'], 'recipient_id' => ['prohibited'], 'user_id' => ['prohibited'], 'mall_id' => ['prohibited']]);
        PortalNotice::visibleTo($request, $request->route('noticePortal'))->where('id', '<=', $data['cursor'])->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);

        return response()->json(['message' => 'قُرئت الإشعارات المعروضة.'])->header('Cache-Control', 'no-store');
    }
}
