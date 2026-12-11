<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests never reach a real web service (for example the API server on
        // port 8001); every inter-module call must be answered by Http::fake().
        config(['services.campus_api.base_url' => 'http://campus-api.test']);
        Http::preventStrayRequests();
    }
}
