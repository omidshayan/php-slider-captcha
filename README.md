# PHP Slider Puzzle CAPTCHA

A lightweight, reusable, session-based slider puzzle CAPTCHA library for PHP applications.

PHP Slider Puzzle CAPTCHA provides an interactive image puzzle challenge that helps protect forms from automated submissions. It can be integrated into login, registration, comment, contact, and other forms without requiring a framework or database.

## Preview

<p align="center">
  <img src="docs/images/captcha-preview.png" alt="PHP Slider Puzzle CAPTCHA" width="700">
</p>

## Features

- Interactive slider puzzle CAPTCHA.
- Image-based challenges generated with PHP GD.
- AJAX-based challenge creation and verification.
- Server-side challenge validation.
- Session-based challenge and token management.
- Configurable challenge expiration and maximum attempts.
- One-time verification tokens.
- Refreshable CAPTCHA challenges.
- Built-in request rate limiting for CAPTCHA creation and verification endpoints.
- Smart CAPTCHA activation based on form submission frequency.
- Configurable rate limits for different form actions.
- File-based rate-limit storage (no database required).
- Automatic cleanup of old rate-limit records.
- Reusable across multiple forms and PHP projects.
- Compatible with plain PHP applications.
- Designed for PHP 7+.

## Requirements

- PHP 7.0 or newer.
- PHP GD extension enabled.
- PHP Sessions enabled.
- A writable CAPTCHA storage directory.
- A web server capable of executing PHP files.

## Project Structure

```text
captcha/
├── captcha.php
├── captcha.config.php
│
├── src/
│   ├── ImageGenerator.php
│   ├── PuzzleCaptcha.php
│   └── RateLimiter.php
│
├── public/
│   ├── api/
│   │   ├── create.php
│   │   └── verify.php
│   │
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css
│   │   └── js/
│   │       └── script.js
│   │
│   └── images/
│       └── captcha/
│
├── storage/
│   ├── .htaccess
│   ├── index.php
│   └── rate-limits/
│
├── examples/
│   ├── basic.php
│   └── test.php
│
└── docs/
    └── images/
        └── captcha-preview.png
```

## Installation

### 1. Copy the library

Copy the entire `captcha` directory into your PHP project.

For example:

```text
my-project/
├── lib/
│   └── captcha/
│       ├── captcha.php
│       ├── captcha.config.php
│       ├── src/
│       ├── public/
│       ├── storage/
│       └── examples/
│
├── index.php
└── ...
```

### 2. Configure the library

Open `captcha.config.php` and configure the paths and CAPTCHA settings.

```php
return [
    // Image directory
    'image_path' => __DIR__ . '/public/images/captcha/',

    // Puzzle dimensions
    'width'       => 320,
    'height'      => 180,
    'piece_size'  => 48,

    // Validation
    'tolerance'     => 5,
    'challenge_ttl' => 120,
    'max_attempts'  => 3,
    'token_ttl'     => 120,

    // Image settings
    'image_quality' => 85,
    'allowed_types' => ['jpg', 'jpeg', 'png'],

    // Security
    'token_length' => 32,

    // CAPTCHA creation endpoint rate limit
    'create_rate_limit'  => 10,
    'create_rate_window' => 60,

    // CAPTCHA verification endpoint rate limit
    'verify_rate_limit'  => 20,
    'verify_rate_window' => 60,

    // File-based rate limiter
    'storage_path' => __DIR__ . '/storage/rate-limits/',
    'rate_limit_enabled' => true,

    // Public URL of the CAPTCHA directory
    'base_url' => '/captcha',
];
```

Make sure `base_url` points to the publicly accessible CAPTCHA directory.

For example, if the library is located at:

```text
https://example.com/lib/captcha/
```

configure:

```php
'base_url' => '/lib/captcha',
```

The web server must be able to access the files inside `public/`, especially the CSS, JavaScript, and API endpoints.

### 3. Set storage permissions

The following directory must be writable by PHP:

```text
captcha/storage/rate-limits/
```

This directory stores rate-limit records as JSON files.

No database is required.

## Basic Usage

### 1. Include the library

```php
require_once __DIR__ . '/captcha/captcha.php';
```

### 2. Load CAPTCHA assets

Call `captcha_assets()` inside the HTML `<head>`:

```php
<head>
    <?php captcha_assets(); ?>
</head>
```

For websites using shared layouts or AJAX navigation systems such as Swup, load these assets from the shared layout so that the CSS and JavaScript remain available across page navigation.

### 3. Add CAPTCHA to a form

Call `captcha_field()` inside your form:

```php
<form method="POST" action="">

    <input type="text" name="name" placeholder="Your name">

    <input type="email" name="email" placeholder="Your email">

    <?php captcha_field(); ?>

    <button type="submit">Submit</button>

</form>
```

### 4. Verify the CAPTCHA token

On form submission:

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['captcha_token'] ?? '';

    if (!captcha_verify($token)) {
        $message = 'CAPTCHA verification failed.';
    } else {
        $message = 'CAPTCHA verified successfully.';
    }
}
```

The `captcha_verify()` function validates and consumes the token. A successfully consumed token cannot be reused.

## Smart CAPTCHA Activation

The library includes a file-based rate limiter that can determine when a CAPTCHA should be required.

Instead of showing CAPTCHA on every form submission, you can allow a configurable number of requests before requiring verification.

For example:

```php
$showCaptcha = captcha_rate_limit(
    'login',
    2,
    3600,
    null,
    false
);
```

This example means:

- Action: `login`
- Allowed requests before CAPTCHA: `2`
- Time window: `3600` seconds (1 hour)
- Identity: Current visitor IP address
- Record request: `false`

The first two requests do not require CAPTCHA. Starting with the third request within the one-hour window, CAPTCHA becomes required.

### Display CAPTCHA only when required

Pass the result to `captcha_field()`:

```php
$showCaptcha = captcha_rate_limit('login', 2, 3600, null, false);
```

```php
<form method="POST" action="">

    <input type="text" name="phone">
    <input type="password" name="password">

    <?php captcha_field($showCaptcha); ?>

    <button type="submit">Login</button>

</form>
```

When `$showCaptcha` is `false`, the CAPTCHA does not open automatically. If verification is required, it opens automatically.

### Check and record form submissions

On the server, check the rate limit again when processing the POST request:

```php
$captchaRequired = captcha_rate_limit('login', 2, 3600);

if ($captchaRequired && !captcha_verify($_POST['captcha_token'] ?? '')) {
    $message = 'Please complete the CAPTCHA verification.';
    return;
}

// Continue with login validation and processing.
```

The default value of the fifth parameter is `true`, so this call records the request.

**Important:** The rate limiter counts every request made to the protected form action, not only failed login attempts. If the configured limit is `2`, the first two recorded requests do not require CAPTCHA, and the third one does.

## Different Rate Limits for Different Forms

Each form action can have its own independent rate limit.

For example:

```php
// Login: CAPTCHA after 2 requests within one hour.
$showLoginCaptcha = captcha_rate_limit('login', 2, 3600, null, false);

// Registration: CAPTCHA after 3 requests within one hour.
$showRegisterCaptcha = captcha_rate_limit('register', 3, 3600, null, false);

// Comments: CAPTCHA after 5 requests within one hour.
$showCommentCaptcha = captcha_rate_limit('comment', 5, 3600, null, false);
```

Use the same action name and rate-limit settings when recording the corresponding POST requests.

This allows the same CAPTCHA library to protect multiple areas of an application independently.

## Reset Rate Limits

After a successful operation, you can reset the rate-limit counter for that action:

```php
captcha_rate_limit_reset('login');
```

Other examples:

```php
captcha_rate_limit_reset('register');

captcha_rate_limit_reset('comment');
```

Resetting one action does not affect other actions.

The reset function uses the same identity as the rate-limit check. If you use a custom identity, pass it to the reset function as well.

## Rate Limiter API

### captcha_rate_limit()

```php
captcha_rate_limit(
    $action,
    $limit,
    $window,
    $identity = null,
    $record = true
);
```

| Parameter | Description |
|---|---|
| `$action` | Unique action name, such as `login` or `register`. |
| `$limit` | Number of recorded requests allowed before CAPTCHA is required. |
| `$window` | Time window in seconds. |
| `$identity` | Optional visitor identity. Defaults to the visitor IP address. |
| `$record` | Whether to record the current request. Defaults to `true`. |

Returns:

- `true`: CAPTCHA is required.
- `false`: CAPTCHA is not required.

Use `$record = false` when checking whether CAPTCHA should be displayed without recording another request.

### captcha_rate_limit_reset()

```php
captcha_rate_limit_reset($action, $identity = null);
```

Clears the rate-limit records for the specified action and identity.

### captcha_verify()

```php
captcha_verify($token);
```

Validates and consumes a CAPTCHA token.

Returns `true` when the token is valid, otherwise `false`.

## Rate Limiting and Storage

The library has two separate rate-limiting mechanisms:

### 1. Form-level rate limiting

Managed by `RateLimiter.php`.

- Uses JSON files.
- Tracks requests by action and visitor identity.
- Supports configurable time windows.
- Uses file locking to protect concurrent updates.
- Cleans up old records automatically.
- Does not require a database.

### 2. CAPTCHA API rate limiting

The challenge creation and verification endpoints also have their own request limits.

These settings are configured separately:

```php
'create_rate_limit'  => 10,
'create_rate_window' => 60,

'verify_rate_limit'  => 20,
'verify_rate_window' => 60,
```

These values limit CAPTCHA API requests per PHP session. They are independent of the form-level rate limiter.

## CAPTCHA Configuration Reference

| Setting | Default | Description |
|---|---:|---|
| `width` | `320` | CAPTCHA background width. |
| `height` | `180` | CAPTCHA background height. |
| `piece_size` | `48` | Puzzle piece size. |
| `tolerance` | `5` | Allowed position difference. |
| `challenge_ttl` | `120` | Challenge lifetime in seconds. |
| `max_attempts` | `3` | Maximum verification attempts per challenge. |
| `token_ttl` | `120` | Verification token lifetime in seconds. |
| `image_quality` | `85` | Generated image quality setting. |
| `token_length` | `32` | Token generation length setting. |
| `rate_limit_enabled` | `true` | Enables or disables form-level rate limiting. |

Additional image, API rate-limit, and storage settings are available in `captcha.config.php`.

## AJAX Navigation and Swup

If your application uses Swup or another AJAX-based page navigation system, the CAPTCHA JavaScript must initialize newly inserted CAPTCHA elements after navigation.

The library exposes:

```javascript
window.initPuzzleCaptcha();
```

You can also initialize CAPTCHA elements inside a specific container:

```javascript
window.initPuzzleCaptcha(container);
```

For Swup, call the initializer after the new page content has been inserted:

```javascript
window.swup.hooks.on('page:view', function() {

    if (typeof window.initPuzzleCaptcha === 'function') {
        window.initPuzzleCaptcha();
    }

});
```

Keep CAPTCHA CSS and JavaScript loaded from a shared layout. The CAPTCHA modal should remain hidden by default and open only when required or when the form requests verification.

## Security Notes

- CAPTCHA challenges are validated on the server.
- Challenge data is stored in the PHP session.
- Verification tokens are generated using secure random bytes.
- Tokens are time-limited and consumed after successful verification.
- Each challenge has a configurable maximum number of attempts.
- CAPTCHA creation and verification endpoints have independent rate limits.
- Form-level rate limiting is stored outside the public assets directory.
- The storage directory should not be publicly accessible.
- Use HTTPS in production.
- Do not trust client-side CAPTCHA results. Always call `captcha_verify()` on the server.
- Do not rely on CAPTCHA as the only protection for sensitive operations. Continue to use normal input validation, authentication, authorization, CSRF protection, and server-side request controls.

## Examples

The `examples/` directory contains:

- `basic.php` — Basic CAPTCHA integration.
- `test.php` — Form-level rate-limit and CAPTCHA activation example.

Use these examples as a starting point when integrating the library into your own PHP application.

## License

Add your project's chosen license before publishing or distributing this library.