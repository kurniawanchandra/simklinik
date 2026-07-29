<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceUnit extends Model
{
    protected $fillable = [
        'code', 'name', 'jasmed_doctor_pct', 'jasmed_nurse_pct',
        'operational_pct', 'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'jasmed_doctor_pct' => 'float',
        'jasmed_nurse_pct' => 'float',
        'operational_pct' => 'float',
    ];

    public function polyclinics(): HasMany
    {
        return $this->hasMany(Polyclinic::class)->orderBy('name');
    }

    public function revenues(): HasMany
    {
        return $this->hasMany(Revenue::class);
    }
}
