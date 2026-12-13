<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class DebugVisibilityTest extends TestCase
{
    public function test_error_500_tidak_memuat_detail_saap_debug_false(): void
    {
        Route::get('/__debug-boom', fn () => throw new RuntimeException('SENSITIVE_DETAIL_123'));

        config(['app.debug' => false]);

        $response = $this->get('/__debug-boom');

        $response->assertStatus(500);
        $response->assertDontSee('SENSITIVE_DETAIL_123');
        $response->assertDontSee('trace');
    }
}
