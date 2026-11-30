<?php

namespace Tests\Feature\Providers;

use App\Models\Department;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class AppServiceProviderTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_queries_slower_than_the_threshold_are_logged_to_the_performance_channel(): void
    {
        DB::select('select 1'); // Run the lazy migrations before lowering the threshold.
        config(['marvel.performance.slow_query_ms' => 0]);

        Log::shouldReceive('channel')->with('performance')->andReturnSelf();
        Log::shouldReceive('warning')->atLeast()->once()->with('Slow database query.', Mockery::on(
            fn (array $context): bool => $context['sql'] === 'select 1' && isset($context['time_ms']),
        ));

        DB::select('select 1');
    }

    public function test_fast_queries_are_not_logged(): void
    {
        Log::shouldReceive('channel')->never();

        DB::select('select 1');
    }

    public function test_lazy_loading_is_prevented_outside_production(): void
    {
        Department::factory()->count(2)->create();

        $this->expectException(LazyLoadingViolationException::class);

        Department::all()->first()->services;
    }
}
