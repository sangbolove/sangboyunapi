# A5 PHP Project

This repository hosts a lightweight PHP codebase that intentionally avoids Node.js or Docker dependencies. It is designed for teams who work with pure PHP and static assets.

## Requirements

- PHP 8.1 or newer (with the `pdo` and `mbstring` extensions enabled)
- [Composer 2](https://getcomposer.org/)
- Git (for cloning the repository)

> **Note:** There is no Node.js toolchain or Docker environment in this project. All workflows rely solely on PHP tooling.

## Installation

1. Clone the repository:
   ```bash
   git clone <repository-url>
   cd <repository-directory>
   ```
2. Install PHP dependencies via Composer:
   ```bash
   composer install
   ```

Composer will install the development tools (PHPUnit and PHP-CS-Fixer) into the `vendor/` directory.

## Development Workflow (PHP only)

- **Run automated tests**
  ```bash
  ./vendor/bin/phpunit
  ```

- **Apply coding standards** (using PHP-CS-Fixer)
  ```bash
  ./vendor/bin/php-cs-fixer fix
  ```
  You can add the `--dry-run --diff` flags to preview changes before applying them.

The default PHP-CS-Fixer configuration enforces PSR-12 styling with a few additional quality-of-life rules. Adjustments can be made in `.php-cs-fixer.php` if team standards evolve.

## Project Structure

```
.
├── src/                # Application source code
├── tests/              # PHPUnit test suite
├── phpunit.xml         # PHPUnit configuration
├── .php-cs-fixer.php   # Coding style configuration
└── composer.json       # Composer configuration
```

## Running in Other Environments

Because this repository relies solely on PHP tooling, you can develop locally or in CI environments that provide PHP and Composer. There is no requirement to set up Node.js packages, Docker images, or container runtimes.
