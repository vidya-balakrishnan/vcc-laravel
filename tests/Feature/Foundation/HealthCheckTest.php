<?php

declare(strict_types=1);

it('reports the application as healthy', function (): void {
    $this->get('/up')->assertOk();
});

it('serves the login page as the entry point', function (): void {
    $this->get('/')->assertRedirect('/login');
    $this->get('/login')->assertOk();
});
