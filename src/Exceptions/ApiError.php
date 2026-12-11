<?php

declare(strict_types=1);

namespace Avisa\Sdk\Exceptions;

use Avisa\Sdk\Http\Response;

/**
 * La API respondio, y respondio que no (§10.4).
 *
 * Lleva el `code` del catalogo, que es contrato, y el `providerCode` de Meta,
 * que no lo es: programar contra el 131047 se rompe el dia que Meta lo
 * renumere; contra `window_closed`, no.
 *
 * `requestId` va siempre. Es lo que convierte «me da un error y no se por que»
 * en una consulta que se puede responder mirando un solo identificador.
 */
final class ApiError extends AvisaException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly int $status,
        /**
         * El codigo del catalogo del §10.4.
         *
         * `errorCode` y no `code`: `Exception::$code` ya existe, es un int y no
         * es readonly. Redeclararlo compila pero deja dos significados en la
         * misma propiedad, y el primero que lea `$e->getCode()` esperando
         * `window_closed` se encuentra un cero.
         */
        public readonly string $errorCode,
        string $message,
        public readonly string $type = 'invalid_request',
        public readonly ?string $providerCode = null,
        public readonly ?string $requestId = null,
        public readonly array $details = [],
        public readonly ?string $docUrl = null,
    ) {
        parent::__construct($message);
    }

    public static function from(Response $response): self
    {
        $error = $response->json()['error'] ?? null;
        $error = is_array($error) ? $error : [];

        return new self(
            status: $response->status,
            errorCode: self::stringOf($error, 'code') ?? 'unknown_error',
            message: self::stringOf($error, 'message')
                ?? 'La API respondio '.$response->status.' sin un cuerpo que se pueda interpretar.',
            type: self::stringOf($error, 'type') ?? 'api_error',
            providerCode: self::stringOf($error, 'provider_code'),
            requestId: self::stringOf($error, 'request_id') ?? $response->requestId(),
            details: is_array($error['details'] ?? null) ? $error['details'] : [],
            docUrl: self::stringOf($error, 'doc_url'),
        );
    }

    /**
     * Si tiene sentido volver a intentarlo.
     *
     * Mismo criterio que el sistema aplica a los errores de Meta: los 4xx de
     * negocio NO se reintentan. Volver a mandar un envio que fallo por falta de
     * consentimiento no cambia el resultado y consume cupo; lo que hace falta
     * es que alguien resuelva el consentimiento.
     */
    public function isRetryable(): bool
    {
        return $this->status === 429 || $this->status >= 500;
    }

    /**
     * @param  array<string, mixed>  $error
     */
    private static function stringOf(array $error, string $key): ?string
    {
        $valor = $error[$key] ?? null;

        return is_string($valor) || is_int($valor) ? (string) $valor : null;
    }
}
