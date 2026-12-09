<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The POS page is protected, so guests are redirected to the login page.
     */
    public function test_guests_are_redirected_from_the_root_page_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}
