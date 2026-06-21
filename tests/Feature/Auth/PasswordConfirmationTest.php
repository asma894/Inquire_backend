<?php

// Password confirmation route not used in our app

test('password confirmation route is not available', function () {
    $this->get('/confirm-password')->assertStatus(404);
});
