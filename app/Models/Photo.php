<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Photo extends Model
{
    use HasUuids;

    protected $fillable = [
        'inspection_item_id',
        'file_path',
        'file_size',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'file_size'  => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function inspectionItem()
    {
        return $this->belongsTo(InspectionItem::class);
    }

    public function getUrlAttribute(): string
    {
        return Storage::url($this->file_path);
    }
}
