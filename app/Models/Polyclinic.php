<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Polyclinic extends Model
{
    protected $fillable = ['service_unit_id', 'name', 'code', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(ServiceUnit::class);
    }
}
