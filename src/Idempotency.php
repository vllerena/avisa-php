<?php

declare(strict_types=1);

namespace Avisa\Sdk;

/**
 * La clave de idempotencia de una operacion.
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * LA CLAVE NO CAMBIA ENTRE REINTENTOS. ES LA RAZON DE QUE ESTE SDK EXISTA
 *
 * Un reintento con una clave nueva no es un reintento: es una operacion nueva
 * que el servidor no tiene forma de reconocer. Si el primer intento llego y la
 * respuesta se perdio en el camino —un timeout de red, un balanceador que corta
 * a los 30 segundos—, reintentar con otra clave programa el recordatorio DOS
 * VECES.
 *
 * Es el fallo mas facil de cometer implementando esto a mano, porque el codigo
 * ingenuo funciona el 99,9 % de las veces: solo falla cuando hay un timeout, y
 * cuando falla nadie lo relaciona con el reintento. Lo que se ve es una
 * paciente quejandose de que recibio el mismo mensaje dos veces, y una cuenta
 * de WhatsApp perdiendo quality rating.
 *
 * Por eso la clave se fija UNA VEZ, al construir la peticion, y viaja con ella
 * hasta que se agotan los intentos.
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * DERIVARLA DE LOS DATOS ES MEJOR QUE GENERARLA AL AZAR. Una clave aleatoria
 * protege del reintento dentro del mismo proceso; una derivada del hecho
 * —«la cita 88213 se agendo»— protege ademas del reintento de MAÑANA, cuando
 * un cron reprocesa la cola de ayer y vuelve a reportar lo mismo. Por eso
 * `forEvent()` es el camino recomendado y `random()` el de emergencia.
 */
final class Idempotency
{
    private function __construct(
        public readonly string $value,
    ) {}

    /**
     * La clave de un hecho concreto: el tipo y el identificador del cliente.
     *
     * Estable por construccion: el mismo hecho reportado dos veces produce la
     * misma clave, sin que quien integra tenga que guardarla en ningun sitio.
     */
    public static function forEvent(string $type, string $externalId): self
    {
        $normalizado = preg_replace('/[^a-zA-Z0-9._-]+/', '-', $type.'-'.$externalId) ?? '';

        return new self(trim(substr($normalizado, 0, 200), '-'));
    }

    /**
     * Una clave al azar.
     *
     * Solo cuando no hay un identificador estable del que derivarla. Protege
     * del reintento de esta llamada y de nada mas: dos ejecuciones distintas
     * del mismo trabajo generan claves distintas y el servidor las tratara como
     * dos operaciones.
     */
    public static function random(): self
    {
        return new self('idk_'.bin2hex(random_bytes(16)));
    }

    public static function of(string $value): self
    {
        return new self($value);
    }
}
