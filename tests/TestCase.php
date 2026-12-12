<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Assert a 422 response from the uniform API error envelope.
     */
    protected function assertValidationError(callable $makeRequest, string ...$keys): void
    {
        $response = $makeRequest();

        $response->assertUnprocessable();

        $details = $response->json('error.details') ?? [];

        foreach ($keys as $key) {
            $this->assertArrayHasKey($key, $details, "Missing validation error for [{$key}].");
        }
    }
}
