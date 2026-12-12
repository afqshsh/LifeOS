<?php

declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_base_path(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $directory = dirname($scriptName);

    return $directory === '/' || $directory === '.' ? '' : rtrim($directory, '/');
}

function app_url(string $path = '/'): string
{
    return app_base_path() . '/' . ltrim($path, '/');
}

function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(): bool
{
    $submittedToken = $_POST['csrf_token'] ?? null;

    return is_string($submittedToken)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submittedToken);
}

function redirect(string $path): never
{
    header('Location: ' . app_url($path), true, 303);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function current_user(PDO $pdo): ?array
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId)) {
        return null;
    }

    $statement = $pdo->prepare(
        'SELECT id, name, email FROM users WHERE id = :id AND is_active = 1'
    );
    $statement->execute(['id' => $userId]);
    $user = $statement->fetch();

    if ($user === false) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

function render_view(string $template, array $data = [], ?array $user = null, ?array $flash = null): void
{
    $viewPath = dirname(__DIR__) . '/Views/' . $template;
    if (!is_file($viewPath)) {
        throw new RuntimeException('The requested page template does not exist.');
    }

    extract($data, EXTR_SKIP);
    ob_start();
    require $viewPath;
    $content = ob_get_clean();

    require dirname(__DIR__) . '/Views/layout.php';
}
