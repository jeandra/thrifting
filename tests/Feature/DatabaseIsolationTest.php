<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseIsolationTest extends TestCase
{
    public function test_suite_runs_against_isolated_testing_database(): void
    {
        $this->assertSame('thrifting_test', DB::connection()->getDatabaseName());
    }
}
