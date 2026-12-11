<?php

use Illuminate\Support\Facades\Route;

test('a missing browser route renders the branded error page', function () {
    $response = $this->get('/missing-page-for-error-test');

    $response->assertNotFound()
        ->assertInertia(fn ($page) => $page
            ->component('Errors/Show')
            ->where('status', 404));
});

test('browser HTTP errors render an Inertia page and preserve their status', function (int $status) {
    Route::get("/error-page-test/{$status}", function () use ($status) {
        abort($status);
    });

    $response = $this->get("/error-page-test/{$status}");

    $response->assertStatus($status)
        ->assertInertia(fn ($page) => $page
            ->component('Errors/Show')
            ->where('status', $status));
})->with([403, 419, 429]);

test('JSON errors remain JSON responses', function () {
    $response = $this->getJson('/missing-json-page-for-error-test');

    $response->assertNotFound()
        ->assertJsonStructure(['message']);
});
