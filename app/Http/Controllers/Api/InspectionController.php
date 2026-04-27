<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inspection;
use App\Models\InspectionItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InspectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $inspections = Inspection::with('items')
            ->where('assigned_to', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $this->formatInspections($inspections, false)]);
    }

    public function updates(Request $request): JsonResponse
    {
        $request->validate([
            'since' => 'required|date',
        ]);

        $inspections = Inspection::with('items')
            ->where('assigned_to', $request->user()->id)
            ->where('updated_at', '>', $request->since)
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json(['data' => $this->formatInspections($inspections, false)]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $inspection = Inspection::with(['items.photos'])->findOrFail($id);

        if ($inspection->assigned_to !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json(['data' => $this->formatInspection($inspection, true)]);
    }

    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'inspection_id'         => 'required|uuid',
            'status'                => 'required|in:in_progress,completed',
            'items'                 => 'required|array',
            'items.*.id'            => 'required|uuid',
            'items.*.status_result' => 'required|in:ok,attention,critical',
            'items.*.notes'         => 'nullable|string',
            'items.*.latitude'      => 'nullable|numeric',
            'items.*.longitude'     => 'nullable|numeric',
            'items.*.completed_at'  => 'nullable|date',
            'updated_at'            => 'nullable|date',
        ]);

        $inspection = Inspection::findOrFail($validated['inspection_id']);

        if ($inspection->assigned_to !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        DB::transaction(function () use ($inspection, $validated) {
            $inspection->update(['status' => $validated['status']]);

            foreach ($validated['items'] as $itemData) {
                InspectionItem::updateOrCreate(
                    [
                        'id'            => $itemData['id'],
                        'inspection_id' => $inspection->id,
                    ],
                    [
                        'status_result' => $itemData['status_result'],
                        'notes'         => $itemData['notes'] ?? null,
                        'latitude'      => $itemData['latitude'] ?? null,
                        'longitude'     => $itemData['longitude'] ?? null,
                        'completed_at'  => $itemData['completed_at'] ?? null,
                    ]
                );
            }
        });

        return response()->json(['message' => 'Inspection synced successfully.']);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:assigned,in_progress,completed',
        ]);

        $inspection = Inspection::findOrFail($id);

        if ($inspection->assigned_to !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $order   = ['assigned' => 0, 'in_progress' => 1, 'completed' => 2];
        $current = $order[$inspection->status];
        $next    = $order[$request->status];

        if ($next < $current) {
            return response()->json([
                'message' => 'Status cannot be reverted.',
            ], 422);
        }

        $inspection->update(['status' => $request->status]);

        return response()->json([
            'data'    => ['status' => $inspection->status],
            'message' => 'Status updated.',
        ]);
    }

    private function formatInspections($inspections, bool $withPhotos): array
    {
        return $inspections->map(fn ($i) => $this->formatInspection($i, $withPhotos))->all();
    }

    private function formatInspection(Inspection $inspection, bool $withPhotos): array
    {
        return [
            'id'            => $inspection->id,
            'title'         => $inspection->title,
            'location_name' => $inspection->location_name,
            'latitude'      => $inspection->latitude,
            'longitude'     => $inspection->longitude,
            'status'        => $inspection->status,
            'assigned_to'   => $inspection->assigned_to,
            'assigned_by'   => $inspection->assigned_by,
            'deadline'      => $inspection->deadline?->toIso8601String(),
            'created_at'    => $inspection->created_at->toIso8601String(),
            'updated_at'    => $inspection->updated_at->toIso8601String(),
            'items'         => $inspection->items->map(fn ($item) => $this->formatItem($item, $withPhotos))->all(),
        ];
    }

    private function formatItem(InspectionItem $item, bool $withPhotos): array
    {
        $data = [
            'id'            => $item->id,
            'inspection_id' => $item->inspection_id,
            'label'         => $item->label,
            'sort_order'    => $item->sort_order,
            'status_result' => $item->status_result,
            'notes'         => $item->notes,
            'latitude'      => $item->latitude,
            'longitude'     => $item->longitude,
            'completed_at'  => $item->completed_at?->toIso8601String(),
        ];

        if ($withPhotos) {
            $data['photos'] = $item->photos->map(fn ($p) => [
                'id'         => $p->id,
                'url'        => $p->url,
                'file_size'  => $p->file_size,
                'sort_order' => $p->sort_order,
            ])->all();
        }

        return $data;
    }
}
