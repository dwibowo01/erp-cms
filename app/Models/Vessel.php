<?php

namespace App\Models;

use App\Observers\ResourceActivityObserver;
use Database\Factories\VesselFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(ResourceActivityObserver::class)]
class Vessel extends Model
{
    /** @use HasFactory<VesselFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Ownership (tenant_id) is assigned by Filament tenancy, never mass assigned from user input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'client_id',
        'name',
        'imo_number',
        'call_sign',
        'type',
        'flag',
        'classification_society',
        'year_built',
        'length_overall',
        'breadth',
        'depth',
        'draft',
        'gross_tonnage',
        'deadweight',
        'is_active',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year_built' => 'integer',
            'length_overall' => 'decimal:2',
            'breadth' => 'decimal:2',
            'depth' => 'decimal:2',
            'draft' => 'decimal:2',
            'gross_tonnage' => 'decimal:2',
            'deadweight' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
