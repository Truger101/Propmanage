<?php

test('redirects the home page to login', function () {
    $this->get('/')->assertRedirect('/login');
});

test('shows the login page', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('PropManage');
});

test('sends guests to the login page', function () {
    $this->get('/owner/dashboard')->assertRedirect('/login');
});
