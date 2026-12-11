<?php

declare(strict_types=1);

namespace Avisa\Sdk;

use Avisa\Sdk\Exceptions\ApiError;
use Avisa\Sdk\Http\Response;

/**
 * Cuando reintentar y cuanto esperar.
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * RETROCESO CON RUIDO, NO SOLO EXPONENCIAL
 *
 * El jitter no es un adorno. Cuando la API devuelve 429 o se cae un momento, no
 * le pasa a una peticion: le pasa a todas las que hay en vuelo. Con un
 * retroceso exacto, todas reintentan en el mismo instante y vuelven a tumbar lo
 * que se estaba recuperando. Es el efecto manada, y se evita con una linea.
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * `Retry-After` MANDA SOBRE EL CALCULO. Si el servidor dice cuanto esperar, lo
 * sabe mejor que nosotros: es quien conoce su ventana de cupo.
 */
final class RetryPolicy
{
    /** Intentos totales, contando el primero. */
    public const DEFAULT_ATTEMPTS = 4;

    private const BASE_MILLIS = 250;

    private const MAX_MILLIS = 20_000;

    public function __construct(
        public readonly int $attempts = self::DEFAULT_ATTEMPTS,
    ) {}

    /**
     * Si un error de la API justifica otro intento.
     */
    public function shouldRetry(ApiError $error, int $attempt): bool
    {
        return $attempt < $this->attempts && $error->isRetryable();
    }

    /**
     * Un fallo de transporte siempre se reintenta mientras queden intentos: no
     * se sabe si la operacion ocurrio, y la clave de idempotencia hace que
     * repetirla sea seguro.
     */
    public function shouldRetryTransport(int $attempt): bool
    {
        return $attempt < $this->attempts;
    }

    /**
     * Microsegundos de espera antes del siguiente intento.
     */
    public function waitMicroseconds(int $attempt, ?Response $response = null): int
    {
        $indicado = $response?->retryAfterSeconds();

        if ($indicado !== null && $indicado > 0) {
            return min($indicado, 60) * 1_000_000;
        }

        $exponencial = min(self::BASE_MILLIS * (2 ** max(0, $attempt - 1)), self::MAX_MILLIS);

        // Hasta un 25 % de ruido. Suficiente para desalinear a mil clientes que
        // reintentan a la vez, poco para que nadie note la demora.
        $ruido = random_int(0, (int) ($exponencial / 4));

        return ($exponencial + $ruido) * 1000;
    }
}
