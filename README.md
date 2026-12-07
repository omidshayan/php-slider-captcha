# PHP Slider Puzzle CAPTCHA

A lightweight, reusable slider puzzle CAPTCHA library for PHP. It helps protect web forms against automated submissions by asking users to move a puzzle piece to the correct position.

The library is framework-independent and requires no database or external dependencies.

## Preview

<p align="center">
  <img
    src="docs/images/captcha-preview.png"
    alt="PHP Slider Puzzle CAPTCHA"
    width="700"
  >
</p>

## Features

- Simple, responsive user interface
- Random image puzzle challenges
- Server-side answer verification
- Single-use security tokens
- Challenge and token expiration
- Configurable maximum attempts
- Session-based rate limiting
- Multiple independent forms per page
- No database required
- No framework dependency
- PHP 7 compatible

## Requirements

- PHP 7 or later
- GD extension enabled
- PHP Sessions enabled
- JavaScript-enabled browser

## Installation

Clone the repository:

```bash
git clone https://github.com/YOUR-USERNAME/php-slider-captcha.git
```

Copy the `captcha` directory into your PHP project.

## Configuration

Open `captcha.config.php` and configure the library:

```php
return [
    'image_path' => __DIR__ . '/public/images/captcha/',

    'width' => 320,
    'height' => 180,
    'piece_size' => 48,

    'tolerance' => 5,
    'challenge_ttl' => 120,
    'max_attempts' => 3,
    'token_ttl' => 120,

    'image_quality' => 85,
    'allowed_types' => ['jpg', 'jpeg', 'png'],

    'token_length' => 32,

    'base_url' => '/your-project/captcha',

    'create_rate_limit' => 10,
    'create_rate_window' => 60,

    'verify_rate_limit' => 20,
    'verify_rate_window' => 60,
];
```

**Important:** Set `base_url` to the public URL path of the CAPTCHA directory. Set `image_path` to its actual filesystem path.

## Usage

### 1. Include the library

```php
require_once __DIR__ . '/captcha/captcha.php';
```

### 2. Load the assets

Place this inside your HTML `<head>`:

```php
<?php captcha_assets(); ?>
```

### 3. Add CAPTCHA to your form

```php
<form method="POST" action="">

    <input type="text" name="username" required>

    <?php captcha_field(); ?>

    <button type="submit">Submit</button>

</form>
```

### 4. Verify the CAPTCHA

Verify the token before processing form data or outputting HTML:

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['captcha_token'] ?? '';

    if (!captcha_verify($token)) {
        die('CAPTCHA verification failed.');
    }

    // Continue processing the form.
}
```

### Public API

| Function | Description |
|---|---|
| `captcha_assets()` | Loads the required CSS and JavaScript files. |
| `captcha_field()` | Renders the CAPTCHA interface and hidden token field. |
| `captcha_verify($token)` | Validates and consumes the security token. |

A successfully verified token can only be used once.

## Project Structure

```text
captcha/
├── captcha.php
├── captcha.config.php
├── src/
│   ├── ImageGenerator.php
│   └── PuzzleCaptcha.php
├── public/
│   ├── api/
│   │   ├── create.php
│   │   └── verify.php
│   ├── assets/
│   │   ├── css/style.css
│   │   └── js/script.js
│   └── images/
│       └── captcha/
└── examples/
    └── basic.php
```

## Security Notes

- CAPTCHA verification is performed server-side.
- Tokens are single-use and expire automatically.
- Rate limiting is session-based in the current implementation.
- Use HTTPS in production.
- Keep PHP sessions enabled across CAPTCHA requests.
- Use CSRF protection separately for sensitive forms.
- CAPTCHA does not replace authentication or other security measures.
- Only one CAPTCHA field is supported per form. Multiple independent forms are supported on the same page.

## Example

See [`examples/basic.php`](examples/basic.php) for a working integration example.

## License

See the [LICENSE](LICENSE) file for license information.
