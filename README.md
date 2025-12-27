# Security-aware PHP Demo Application

This project provides a minimal PHP application that showcases:

- **IP rate limiting** middleware backed by a cache storage implementation.
- **Input sanitisation** using an HTML purifier implemented in PHP.
- **Secure database access** relying on bound parameters to mitigate SQL injection.
- **Security logging** of requests that are denied by the rate limiter.

The implementation is framework-agnostic and does not rely on Node.js or Docker runtimes.

## Getting started

1. Start the built-in PHP server:

   ```bash
   php -S 0.0.0.0:8000 -t public
   ```

2. Interact with the demo endpoint:

   ```bash
   curl -X POST http://localhost:8000 \
        -H 'Content-Type: application/json' \
        -d '{"name": "Example", "message": "<script>alert(1)</script>Hello"}'
   ```

   The stored payload is cleaned to remove malicious markup and written to a SQLite database with parameter binding.

3. Trigger the rate limiter by issuing more than the configured number of requests (100 by default) inside the 60-second window. Blocked requests are recorded in `storage/logs/security.log` and return HTTP 429 responses.

## Configuration

The `config/security.php` file exposes the main configuration values:

- `rate_limit.max_requests` – allowed requests within the window.
- `rate_limit.time_window` – time window in seconds.
- `security.allowed_tags` / `security.allowed_attributes` – allowed HTML fragments after purification.
- `database` – connection details for the built-in SQLite datastore.

Cache files are stored under `storage/cache`, logs under `storage/logs`, and the SQLite database under `storage/database`.
