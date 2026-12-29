<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the public pages, and takes logged-in people to their panel', function () {
    config(['tourcraft.whatsapp' => null, 'tourcraft.email' => null]);
    foreach (['/', '/privacy', '/terms'] as $page) {
        $this->get($page)->assertOk()->assertDontSee('wa.me')->assertDontSee('mailto:')->assertSee('/admin/login');
    }
    config(['tourcraft.whatsapp' => '+91 98765 43210', 'tourcraft.email' => 'hello@example.com']);
    foreach (['/', '/privacy', '/terms'] as $page) {
        $this->get($page)->assertOk()->assertSee('https://wa.me/919876543210', false)->assertSee('hello@example.com');
    }
    $this->actingAs(User::factory()->create())->get('/')->assertRedirect('/admin');
});
