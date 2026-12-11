<?php

declare(strict_types=1);

namespace Avisa\Sdk\Http;

/**
 * Una peticion a la API, ya resuelta.
 *
 * Inmutable a proposito: es lo que se reintenta. Si el cuerpo o las cabeceras
 * pudieran cambiar entre intentos, el segundo intento seria otra peticion —y
 * la `Idempotency-Key` estaria mintiendo sobre que las dos son la misma.
 */
final readonly class Request
{
    /**
     * @param  array<string, mixed>|null  $body
     * @param  array<string, string>  $query
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public string $method,
        public string $path,
        public ?array $body = null,
        public array $query = [],
        public array $headers = [],
    ) {}

    public function encodedBody(): ?string
    {
        if ($this->body === null) {
            return null;
        }

        $json = json_encode($this->body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $json === false ? '{}' : $json;
    }

    /**
     * @return non-empty-string siempre lleva al menos la barra separadora
     */
    public function url(string $baseUrl): string
    {
        $url = rtrim($baseUrl, '/').'/'.ltrim($this->path, '/');

        return $this->query === [] ? $url : $url.'?'.http_build_query($this->query);
    }
}
