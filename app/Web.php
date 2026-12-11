<?php
declare(strict_types=1);

final class Web
{
    public static function start(string $base): void
    {
        session_start([
            'use_strict_mode' => true,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);

        set_exception_handler(static function (Throwable $error) use ($base): void {
            error_log((string) $error);
            http_response_code(500);
            $message = 'No se pudo completar la operación. Revisa la configuración de MySQL y el registro PHP.';
            Web::page('Error', $base, '', 'error', ['message' => $message]);
        });
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }

    public static function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function verifyToken(mixed $token): void
    {
        if (!is_string($token) || !hash_equals(self::token(), $token)) {
            self::fail(403, 'El formulario venció. Abre el formulario e inténtalo de nuevo.');
        }
    }

    public static function id(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 4294967295],
        ]);
        return $id === false ? null : $id;
    }

    public static function input(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    public static function length(string $value): int
    {
        return preg_match_all('/./us', $value) ?: 0;
    }

    public static function fail(int $status, string $message): never
    {
        http_response_code($status);
        self::page('Aviso', '../../', '', 'error', ['message' => $message]);
        exit;
    }

    public static function page(string $title, string $base, string $section, string $view, array $data = []): void
    {
        require __DIR__ . '/../includes/header.php';
        require __DIR__ . '/../includes/' . $view . '.php';
        require __DIR__ . '/../includes/footer.php';
    }
}
