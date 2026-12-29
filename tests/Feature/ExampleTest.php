<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        (require database_path('migrations/2026_04_15_000001_create_pricing_plans_table.php'))->up();
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
