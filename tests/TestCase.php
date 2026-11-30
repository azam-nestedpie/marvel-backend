<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Monolog\Handler\NullHandler;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Keep test runs out of the real audit/performance log files.
        // Tests that assert on logging mock the Log facade instead.
        foreach (['submissions', 'security', 'performance', 'admin'] as $channel) {
            config(["logging.channels.{$channel}" => ['driver' => 'monolog', 'handler' => NullHandler::class]]);
        }
    }
}
