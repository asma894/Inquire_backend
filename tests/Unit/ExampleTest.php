<?php

test('that true is true', function () {
    expect(true)->toBeTrue();
});

test('basic math works', function () {
    expect(1 + 1)->toBe(2);
});
