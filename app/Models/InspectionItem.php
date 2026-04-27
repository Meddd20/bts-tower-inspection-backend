<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class InspectionItem extends Model
{
    use HasUuids;

    protected $fillable = [
        'id',
        'inspection_id',
        'label',
        'sort_order',
        'status_result',
        'notes',
        'latitude',
        'longitude',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude'     => 'float',
            'longitude'    => 'float',
            'completed_at' => 'datetime',
        ];
    }

    public function inspection()
    {
        return $this->belongsTo(Inspection::class);
    }

    public function photos()
    {
        return $this->hasMany(Photo::class)->orderBy('sort_order');
    }
}
