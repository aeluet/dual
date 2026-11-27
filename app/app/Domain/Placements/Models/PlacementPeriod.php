<?php

namespace App\Domain\Placements\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PlacementPeriodFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A date range with its own timetable (calendar .xls row, RF-CAL-*, RF-ALT-02).
 *
 * @property int $id
 * @property int $placement_id
 * @property int|null $call_no
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property int|null $days
 * @property list<string> $weekdays
 * @property string|null $slot1_start
 * @property string|null $slot1_end
 * @property string|null $slot2_start
 * @property string|null $slot2_end
 * @property bool $rotating_shifts
 * @property string|null $hours_per_day
 * @property int|null $total_hours
 */
class PlacementPeriod extends Model
{
    /** @use HasFactory<PlacementPeriodFactory> */
    use HasFactory;

    public const WEEKDAYS = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];

    /** @var list<string> */
    protected $fillable = [
        'placement_id', 'call_no', 'starts_on', 'ends_on', 'days', 'weekdays',
        'slot1_start', 'slot1_end', 'slot2_start', 'slot2_end', 'rotating_shifts', 'hours_per_day', 'total_hours',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'weekdays' => 'array',
            'rotating_shifts' => 'boolean',
            'hours_per_day' => 'decimal:2',
            'total_hours' => 'integer',
            'days' => 'integer',
            'call_no' => 'integer',
        ];
    }

    /** @return BelongsTo<Placement, $this> */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }
}
