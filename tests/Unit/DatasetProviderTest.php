<?php

use App\Models\DatasetProvider;

// Unit tests — pure model logic, attributes set in-memory (no persistence).

test('file-upload types do not need extra config', function () {
    foreach (['pdf', 'excel', 'csv'] as $type) {
        expect((new DatasetProvider(['type' => $type]))->needsConfig())->toBeFalse();
    }
});

test('no type needs admin-stored config (credentials live on the mobile side)', function () {
    foreach (['firebase', 'google_sheets', 'mysql', 'api', 'json', 'csv', 'excel'] as $type) {
        expect((new DatasetProvider(['type' => $type]))->needsConfig())->toBeFalse();
    }
});

test('a csv provider is always considered configured', function () {
    $provider = new DatasetProvider(['type' => 'csv']);
    expect($provider->isConfigured())->toBeTrue();
});

test('a connection provider is always considered configured (no admin credentials stored)', function () {
    $provider = new DatasetProvider(['type' => 'mysql', 'config' => null]);
    expect($provider->isConfigured())->toBeTrue();
});

test('a connection provider with config is configured', function () {
    $provider = new DatasetProvider(['type' => 'mysql', 'config' => ['host' => 'db.example.com']]);
    expect($provider->isConfigured())->toBeTrue();
});

test('getConfigValue returns the value or a default', function () {
    $provider = new DatasetProvider(['type' => 'mysql', 'config' => ['host' => 'db.example.com']]);
    expect($provider->getConfigValue('host'))->toBe('db.example.com')
        ->and($provider->getConfigValue('missing', 'fallback'))->toBe('fallback');
});

test('availableTypes includes the supported source types', function () {
    $types = DatasetProvider::availableTypes();
    expect($types)->toHaveKeys(['csv', 'excel', 'mysql', 'api', 'firebase', 'google_sheets']);
});
