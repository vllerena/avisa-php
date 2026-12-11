<?php

declare(strict_types=1);

namespace Avisa\Sdk\Resources;

use Avisa\Sdk\Avisa;

/**
 * Lo que esta a punto de salir, y como pararlo (R-05).
 *
 * Normalmente cancelar no hace falta pedirlo: el playbook lleva `cancel_on` y
 * un evento de cancelacion anula sus programados solo. Esto es para lo que el
 * playbook no cubre — la recepcionista que anula a mano.
 */
final readonly class Scheduled
{
    public function __construct(
        private Avisa $client,
    ) {}

    /**
     * Ascendente por `send_at`: lo primero que devuelve es lo primero que sale.
     *
     * @param  array<string, string>  $filters  contact_id, run_id, status, cursor
     * @return array<string, mixed>
     */
    public function list(array $filters = []): array
    {
        return $this->client->get('/api/v1/scheduled', $filters);
    }

    /**
     * Cancela por su token.
     *
     * El token llega en la respuesta del evento y en el listado. Un 404 es
     * «ese token no existe»; un 400 con `details.status` es «llegaste tarde,
     * ya salio» — y esa diferencia importa, porque en el segundo caso hay que
     * llamar a la paciente.
     *
     * @return array<string, mixed>
     */
    public function cancel(string $cancelToken, ?string $reason = null): array
    {
        return $this->client->post(
            '/api/v1/scheduled/'.$cancelToken.'/cancel',
            $reason === null ? [] : ['reason' => $reason],
        );
    }
}
