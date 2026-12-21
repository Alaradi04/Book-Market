<?php

declare(strict_types=1);

namespace BookLoop\Core;

final readonly class Response
{
    public function __construct(
        public string $body,
        public int $status = 200,
        public array $headers = [],
    ) {
    }

    public static function view(string $template, array $data = [], int $status = 200): self
    {
        return new self(self::render($template, $data), $status);
    }

    // Template variables must never overwrite the response status.
    private static function render(string $template, array $data): string
    {
        ob_start();
        try {
            $escape = static fn(string $text) => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $signedIn = isset($_SESSION['user_id']);
            require __DIR__ . '/../Views/' . $template . '.php';
            $content = ob_get_contents();
            ob_clean();
            require __DIR__ . '/../Views/layouts/site.php';
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public static function error(int $status, array $headers = []): self
    {
        $page = self::view('errors/http', ['status' => $status]);
        return new self($page->body, $status, $headers);
    }

    public static function redirect(string $path): self
    {
        return new self('', 303, ['Location' => $path]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('Cache-Control: private, no-store');
        foreach ($this->headers + ['Content-Type' => 'text/html; charset=utf-8'] as $name => $value) {
            header("$name: $value");
        }
        echo $this->body;
    }
}
