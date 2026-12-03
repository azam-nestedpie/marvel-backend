<?php

namespace App\Models;

use App\Enums\BatchStatus;
use App\Models\Concerns\FlushesContentCache;
use Database\Factories\CourseBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A scheduled intake (cohort) of a course.
 */
#[Fillable(['course_id', 'name', 'starts_on', 'ends_on', 'schedule', 'venue', 'capacity', 'status'])]
class CourseBatch extends Model
{
    /** @use HasFactory<CourseBatchFactory> */
    use FlushesContentCache, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'capacity' => 'integer',
            'status' => BatchStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<StudentRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(StudentRegistration::class);
    }

    /**
     * Batches that students can still register for.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function acceptingRegistrations(Builder $query): void
    {
        $query->whereIn('status', [BatchStatus::Upcoming, BatchStatus::Open])
            ->whereDate('starts_on', '>=', today());
    }
}
