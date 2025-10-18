<?php

declare(strict_types=1);

return [
    'auth' => [
        'password_algo' => 'sha256',
        'users' => [
            'admin' => [
                'password_hash' => '17be78835ca86258a370081b9f6de0587614efe3ce69c663c37d9e587304466f',
            ],
        ],
    ],
    'remember_me' => [
        'cookie_name' => 'remember_me_token',
        'expires' => 30 * 24 * 60 * 60,
        'secret_key' => '53a407279e4a18bf479220c482344aa3047bd0f26a9e6611c9684c27636be6d6',
    ],
];
