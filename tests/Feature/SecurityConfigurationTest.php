<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecurityConfigurationTest extends TestCase
{
    public function test_debug_routes_are_not_accessible(): void
    {
        Http::preventStrayRequests();

        $this->get('/test')->assertNotFound();
        $this->get('/test2')->assertNotFound();
    }
}
