<?php

declare(strict_types=1);

namespace Avisa\Sdk\Resources;

use Avisa\Sdk\Avisa;
use Avisa\Sdk\Idempotency;

/**
 * Eventos de negocio: la entrada principal de la API.
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * SE REPORTA UN HECHO, NO SE PIDE UN ENVIO
 *
 * «Se agendo la cita 88213» y no «manda este texto a este numero». Que mensaje
 * corresponde, cuando sale, si la ventana esta abierta y cuanto cuesta lo
 * decide Avisa, y por eso una campaña o un recordatorio se cambian sin
 * tocar el sistema que reporta.
 * ═══════════════════════════════════════════════════════════════════════════
 */
final readonly class Events
{
    public function __construct(
        private Avisa $client,
    ) {}

    /**
     * Reporta un hecho.
     *
     * La clave de idempotencia se deriva de `type` y `external_id` si no se
     * indica otra. Es lo que hace que reportar la misma cita dos veces —porque
     * un cron reproceso la cola de ayer— no programe dos recordatorios.
     *
     * @param  array<string, mixed>  $event
     * @return array<string, mixed>
     */
    public function create(array $event, ?Idempotency $idempotency = null): array
    {
        return $this->client->post('/api/v1/events', $event, $idempotency ?? $this->keyFor($event));
    }

    /**
     * @return array<string, mixed>
     */
    public function find(string $id): array
    {
        return $this->client->get('/api/v1/events/'.$id);
    }

    /**
     * Los runs que arranco un evento, con sus programados y sus cancel_token.
     *
     * @return array<string, mixed>
     */
    public function runs(string $id): array
    {
        return $this->client->get('/api/v1/events/'.$id.'/runs');
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function keyFor(array $event): Idempotency
    {
        $tipo = $event['type'] ?? null;
        $externo = $event['external_id'] ?? null;

        if ((is_string($tipo) && $tipo !== '') && (is_string($externo) || is_int($externo))) {
            return Idempotency::forEvent($tipo, (string) $externo);
        }

        /*
         * Sin `external_id` no hay de que derivarla, asi que se genera al azar
         * y solo protege de ESTE reintento. Es una razon mas para mandar
         * siempre el identificador del hecho en el sistema de origen.
         */
        return Idempotency::random();
    }
}
