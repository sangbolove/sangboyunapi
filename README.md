# Security Middleware Demo

This project provides a lightweight PHP bootstrap demonstrating three core features:

- **CSRF protection** handled via middleware and a token manager.
- **Configurable CORS whitelist** loaded from `config/app.php`.
- **Reusable request validator** capable of validating input data and returning error messages.

## Running locally

The entry point lives at `public/index.php`. Serve the project using PHP's built-in web server:

```
php -S localhost:8000 -t public
```

Visit `http://localhost:8000/` to load a sample form. The form embeds a CSRF token, which is required for every non-GET request. A missing or invalid token returns an HTTP `419` response.

## Configuration

Update the CORS whitelist and behaviour in `config/app.php`:

```php
return [
    'cors' => [
        'allowed_origins' => [
            'http://localhost:3000',
        ],
        'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'X-Requested-With', 'X-CSRF-TOKEN'],
        'exposed_headers' => ['Content-Type'],
        'max_age' => 7200,
        'allow_credentials' => true,
    ],
    'csrf' => [
        'token_field' => '_token',
        'storage_key' => '_csrf_token',
    ],
];
```

## Request validation

Use the `App\Validation\RequestValidator` to validate request data:

```php
use App\Validation\RequestValidator;

$validator = new RequestValidator();

if (! $validator->validate($requestData, [
    'email' => 'required|email',
    'name' => 'required|string|min:3',
])) {
    $errors = $validator->errors();
}
```

Custom error messages can be supplied via the optional third argument passed to `validate()`.
