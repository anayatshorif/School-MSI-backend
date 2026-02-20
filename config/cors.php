<?php

return [
    'enabled' => true,
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'logout', 'register', 'password/*'], // Adjust paths as needed
    'allowed_origins' => ['http://localhost:3000', 'http://127.0.0.1:3000', "http://127.0.0.1:8000"], // Adjust to your frontend's exact URL(s)
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'allowed_methods' => ['*'],
    'max_age' => 0,
    'supports_credentials' => true, // Often needed for local development with session/cookies
];
