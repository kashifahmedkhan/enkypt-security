# WP Cipher

Advanced WordPress security platform with malware scanning, WAF, and vulnerability detection.

Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

## Requirements

- PHP 7.4+
- WordPress 6.0+
- Node.js 18+
- Composer

## Development Setup

```bash
# Install PHP dependencies
composer install

# Install JS dependencies
npm install

# Build frontend
npm run build

# Development mode (hot reload)
npm run dev
```

## Code Quality

```bash
# PHP linting (WordPress standards)
composer phpcs

# Auto-fix PHP issues
composer phpcbf

# TypeScript type checking
npm run type-check

# ESLint
npm run lint

# Prettier formatting
npm run format
```

## Testing

```bash
# PHP unit tests
composer test

# JavaScript tests
npm test
```

## License

GPL v2 or later.
