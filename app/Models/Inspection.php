<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Inspection extends Model
{
    use HasUuids;

    protected $fillable = [
        'id',
        'title',
        'location_name',
        'latitude',
        'longitude',
        'status',
        'assigned_to',
        'assigned_by',
        'deadline',
    ];

    protected function casts(): array
    {
        return [
            'latitude'  => 'float',
            'longitude' => 'float',
            'deadline'  => 'datetime',
        ];
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function items()
    {
        return $this->hasMany(InspectionItem::class)->orderBy('sort_order');
    }
}
