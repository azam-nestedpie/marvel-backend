<?php

namespace App\Models;

use App\Enums\DeliveryMode;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Concerns\HasAttachments;
use App\Models\Concerns\HasReference;
use Database\Factories\StudentRegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A Digital Academy student registration submitted from the public site.
 */
#[Fillable([
    'course_id', 'course_batch_id', 'full_name', 'email', 'phone', 'gender', 'date_of_birth', 'address',
    'city', 'education_level', 'occupation', 'preferred_mode', 'prior_experience', 'goals', 'how_heard',
    'status', 'payment_status', 'amount_paid', 'admin_notes', 'reviewed_by', 'reviewed_at',
    'consented_at', 'ip_address',
])]
#[Hidden(['ip_address'])]
class StudentRegistration extends Model
{
    /** @use HasFactory<StudentRegistrationFactory> */
    use HasAttachments, HasFactory, HasReference, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'preferred_mode' => DeliveryMode::class,
            'status' => RegistrationStatus::class,
            'payment_status' => PaymentStatus::class,
            'amount_paid' => 'decimal:2',
            'reviewed_at' => 'datetime',
            'consented_at' => 'datetime',
        ];
    }

    protected function referencePrefix(): string
    {
        return 'REG';
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<CourseBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(CourseBatch::class, 'course_batch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', RegistrationStatus::Pending);
    }
}
