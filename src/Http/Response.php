<?php

declare(strict_types=1);

namespace Avisa\Sdk\Http;

/**
 * Lo que devolvio la API.
 *
 * Guarda el cuerpo CRUDO ademas del decodificado. Cuando algo va mal, lo que
 * hace falta para depurar es lo que llego exactamente, no nuestra
 * interpretacion de lo que llego.
 */
final readonly class Response
{
    /**
     * @param  array<string, string>  $headers  en minusculas
     */
    public function __construct(
        public int $status,
        public string $body,
        public array $headers = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function json(): array
    {
        $decoded = json_decode($this->body, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    /**
     * Si la API reprodujo una respuesta guardada en vez de volver a ejecutar.
     *
     * Es la confirmacion de que la idempotencia funciono: el reintento no
     * duplico nada. Merece la pena exponerlo, porque quien integra necesita
     * poder verlo en sus propios logs.
     */
    public function replayed(): bool
    {
        return ($this->headers['idempotency-replayed'] ?? '') === 'true';
    }

    public function requestId(): ?string
    {
        $body = $this->json();
        $error = $body['error'] ?? null;

        if (is_array($error) && is_string($error['request_id'] ?? null)) {
            return $error['request_id'];
        }

        return $this->headers['x-request-id'] ?? null;
    }

    public function retryAfterSeconds(): ?int
    {
        $cabecera = $this->headers['retry-after'] ?? null;

        if (is_string($cabecera) && is_numeric($cabecera)) {
            return (int) $cabecera;
        }

        $detalles = $this->json()['error']['details'] ?? null;

        if (is_array($detalles) && is_numeric($detalles['retry_after_seconds'] ?? null)) {
            return (int) $detalles['retry_after_seconds'];
        }

        return null;
    }
}
