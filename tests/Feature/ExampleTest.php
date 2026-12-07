<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_signed_in_users_see_the_dashboard(): void
    {
        $this->actingAs($this->user('staff'))->get('/')->assertOk();
    }
}
