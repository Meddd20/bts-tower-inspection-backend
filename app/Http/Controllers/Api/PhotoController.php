<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inspection;
use App\Models\InspectionItem;
use App\Models\Photo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PhotoController extends Controller
{
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'item_id' => 'required|uuid|exists:inspection_items,id',
            'photo'   => 'required|file|max:5120|mimes:jpeg,png',
        ]);

        $item = InspectionItem::findOrFail($request->item_id);

        $inspection = Inspection::findOrFail($item->inspection_id);
        if ($inspection->assigned_to !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($item->photos()->count() >= 3) {
            return response()->json([
                'message' => 'Maximum 3 photos per item.',
            ], 422);
        }

        $file     = $request->file('photo');
        $path     = $file->store('photos', 'public');
        $fileSize = $file->getSize();

        $photo = Photo::create([
            'inspection_item_id' => $item->id,
            'file_path'          => $path,
            'file_size'          => $fileSize,
            'sort_order'         => ($item->photos()->max('sort_order') ?? -1) + 1,
        ]);

        return response()->json([
            'data' => [
                'id'        => $photo->id,
                'url'       => Storage::url($photo->file_path),
                'file_size' => $photo->file_size,
            ],
        ], 201);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $photo = Photo::findOrFail($id);

        $item       = InspectionItem::findOrFail($photo->inspection_item_id);
        $inspection = Inspection::findOrFail($item->inspection_id);

        if ($inspection->assigned_to !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        Storage::disk('public')->delete($photo->file_path);
        $photo->delete();

        return response()->json(['message' => 'Photo deleted.']);
    }
}
