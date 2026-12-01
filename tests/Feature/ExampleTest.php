<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     *
     * @return void
     */
    public function test_example()
    {
        // "/" sends visitors to the dashboard (which then asks them to sign in)
        $this->get('/')->assertRedirect('dashboard');
    }
}
