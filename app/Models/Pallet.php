<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pallet extends Model
{
    use \App\Models\Concerns\Recoverable;

    protected $fillable = [
        // 'pallet_number',
        'status',
        'current_booking_id',
        'line',
        'slot_section',
        // 'box_capacity',
        'filled_boxes'
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'current_booking_id');
    }
    // Di dalam class Pallet
    public function placementDetails()
    {
        // All placements recorded in this slot.
        return PlacementDetail::where('line', $this->line)
            ->where('slot_section', $this->slot_section);
    }
    public function contents()
    {
        return $this->hasMany(PalletContent::class, 'pallet_id');
    }
}
