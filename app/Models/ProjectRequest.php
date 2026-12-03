<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\ProjectRequestStatus;
use App\Models\Concerns\HasAttachments;
use App\Models\Concerns\HasReference;
use Database\Factories\ProjectRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A client project / quote request.
 */
#[Fillable([
    'department_id', 'service_id', 'name', 'email', 'phone', 'company', 'company_website',
    'project_title', 'description', 'budget_range', 'timeline', 'preferred_start_date', 'status',
    'priority', 'assigned_to', 'quoted_amount', 'currency', 'admin_notes', 'consented_at', 'ip_address',
])]
#[Hidden(['ip_address'])]
class ProjectRequest extends Model
{
    /** @use HasFactory<ProjectRequestFactory> */
    use HasAttachments, HasFactory, HasReference, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'preferred_start_date' => 'date',
            'status' => ProjectRequestStatus::class,
            'priority' => Priority::class,
            'quoted_amount' => 'decimal:2',
            'consented_at' => 'datetime',
        ];
    }

    protected function referencePrefix(): string
    {
        return 'PRJ';
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNotIn('status', [
            ProjectRequestStatus::Completed,
            ProjectRequestStatus::Declined,
            ProjectRequestStatus::Closed,
        ]);
    }
}
