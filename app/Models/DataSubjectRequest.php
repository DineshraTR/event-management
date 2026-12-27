<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataSubjectRequest extends Model
{
    protected $fillable = [
        'customer_id',
        'requester_name',
        'requester_contact',
        'requester_capacity',
        'request_type',
        'status',
        'identity_verified_at',
        'received_at',
        'due_date',
        'responded_at',
        'refusal_reason',
        'appeal_rights_notified',
        'handled_by',
        'notes',
    ];

    protected $casts = [
        'identity_verified_at' => 'datetime',
        'received_at' => 'date',
        'due_date' => 'date',
        'responded_at' => 'datetime',
        'appeal_rights_notified' => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Calculate due date adding N working days (Mon-Fri) per PDPA s.17(1).
     * shortcut: does not exclude Sri Lankan mercantile/poya public holidays; adjust due_date manually if needed.
     */
    public static function addWorkingDays(Carbon $start, int $workingDays = 21): Carbon
    {
        $date = $start->copy();
        $added = 0;
        while ($added < $workingDays) {
            $date->addDay();
            if (!$date->isWeekend()) {
                $added++;
            }
        }

        return $date;
    }
}
