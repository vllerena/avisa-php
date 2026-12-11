<?php

declare(strict_types=1);

namespace Avisa\Sdk\Webhooks;

use SensitiveParameter;

/**
 * Verifica que un webhook viene de Avisa (§7.9).
 *
 * ```php
 * $verificador = new SignatureVerifier($secreto);
 *
 * if (! $verificador->verify($cuerpoCrudo, $_SERVER['HTTP_X_AVISA_SIGNATURE'] ?? '', $_SERVER['HTTP_X_AVISA_TIMESTAMP'] ?? '')) {
 *     http_response_code(401);
 *     exit;
 * }
 * ```
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * ESTO ESTA EN EL SDK PORQUE ES LO QUE MAS SE IMPLEMENTA MAL
 *
 * Las dos formas de equivocarse son silenciosas y las dos dejan la puerta
 * abierta:
 *
 *   · Comparar con `===`. La salida temprana filtra por tiempo cuantos bytes
 *     iniciales acerto quien lo intenta, y con eso se reconstruye una firma
 *     byte a byte. Se compara con `hash_equals`.
 *
 *   · Ignorar el timestamp. Sin ventana de tolerancia, quien capture una
 *     entrega puede reproducirla mañana y el sistema del cliente creera que
 *     una cita se acaba de cancelar.
 *
 * Y una tercera que no es de seguridad pero rompe igual: firmar el cuerpo YA
 * PARSEADO. Se firma el cuerpo CRUDO, byte a byte, tal como llego. Un
 * `json_decode` seguido de `json_encode` cambia el orden de las claves y el
 * escapado, y la firma deja de coincidir sin que nada explique por que.
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Mientras Avisa rota el secreto de tu endpoint, la cabecera trae dos firmas
 * separadas por coma: una con el secreto nuevo y otra con el anterior. Basta
 * con que una cuadre, asi que puedes desplegar el secreto nuevo cuando quieras
 * dentro de las 24 horas de gracia.
 */
final readonly class SignatureVerifier
{
    /** Lo que se acepta de desfase. El mismo valor que usa el emisor. */
    public const TOLERANCE_SECONDS = 300;

    public const SIGNATURE_HEADER = 'X-Avisa-Signature';

    public const TIMESTAMP_HEADER = 'X-Avisa-Timestamp';

    public const DELIVERY_HEADER = 'X-Avisa-Delivery';

    public function __construct(
        #[SensitiveParameter]
        private string $secret,
        private int $toleranceSeconds = self::TOLERANCE_SECONDS,
    ) {}

    /**
     * @param  string  $rawBody  el cuerpo tal como llego, sin parsear
     */
    public function verify(string $rawBody, string $signature, string $timestamp, ?int $now = null): bool
    {
        if (! is_numeric($timestamp)) {
            return false;
        }

        $enviado = (int) $timestamp;
        $ahora = $now ?? time();

        if (abs($ahora - $enviado) > $this->toleranceSeconds) {
            return false;
        }

        $esperada = $this->expected($rawBody, $enviado);
        $coincide = false;

        foreach (explode(',', $signature) as $firma) {
            $coincide = hash_equals($esperada, trim($firma)) || $coincide;
        }

        return $coincide;
    }

    /**
     * La firma que deberia traer. Publica para poder depurar una que no cuadra.
     */
    public function expected(string $rawBody, int $timestamp): string
    {
        return 'sha256='.hash_hmac('sha256', $timestamp.'.'.$rawBody, $this->secret);
    }
}
