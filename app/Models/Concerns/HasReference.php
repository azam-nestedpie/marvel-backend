<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Generates a human-friendly unique reference (e.g. "REG-26-8F3K2Q") on creation,
 * which can be shared with the client/student for follow-up.
 *
 * @mixin Model
 */
trait HasReference
{
    protected static function bootHasReference(): void
    {
        static::creating(function (Model $model): void {
            if (blank($model->reference)) {
                $model->reference = $model->generateUniqueReference();
            }
        });
    }

    /**
     * Short prefix identifying the record type, e.g. "REG".
     */
    abstract protected function referencePrefix(): string;

    public function generateUniqueReference(): string
    {
        do {
            $reference = sprintf('%s-%s-%s', $this->referencePrefix(), now()->format('y'), Str::upper(Str::random(6)));
        } while (
            static::query()
                ->when(in_array(SoftDeletes::class, class_uses_recursive(static::class), true), fn ($query) => $query->withTrashed())
                ->where('reference', $reference)
                ->exists()
        );

        return $reference;
    }
}
