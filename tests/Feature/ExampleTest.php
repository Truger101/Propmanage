<?php

test('redirects guests to the locked login page', function () {
    $this->get('/')->assertRedirect('/login');
});
