<?php

declare(strict_types=1);

namespace BookLoop\Core;

final readonly class Request
{
    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $form = [],
        public array $files = [],
    ) {
    }

    public static function capture(): self
    {
        // Keep the raw path separate from the query, even for repeated leading slashes.
        $path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
        return new self($_SERVER['REQUEST_METHOD'], $path, $_GET, $_POST, $_FILES);
    }

    public function effectiveMethod(): string
    {
        if ($this->method !== 'POST' || !array_key_exists('_method', $this->form)) {
            return $this->method;
        }

        $override = $this->form['_method'];
        return in_array($override, ['PATCH', 'DELETE'], true) ? $override : '';
    }
}
