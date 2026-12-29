<?php

it('redirects the root to the home panel', function () {
    $response = $this->get('/');

    $response->assertRedirect('/admin');
});
