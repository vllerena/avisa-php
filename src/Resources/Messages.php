<?php

declare(strict_types=1);

namespace Avisa\Sdk\Resources;

use Avisa\Sdk\Avisa;

/**
 * Envio directo, sin playbook.
 *
 * Es la excepcion, no la puerta principal: existe para lo que ningun playbook
 * cubre —la respuesta manual de un agente, un aviso puntual— y no para
 * construirse un motor de recordatorios por fuera. Lo que se reporta son
 * EVENTOS.
 *
 * Devuelve 202 y `queued`, nunca «enviado»: el mensaje sale por el motor, con
 * su limite de cupo por canal y sus reintentos.
 */
final readonly class Messages
{
    public function __construct(
        private Avisa $client,
    ) {}

    /**
     * @param  array<array-key, string>  $variables
     * @return array<string, mixed>
     */
    public function sendTemplate(
        string $contactId,
        string $template,
        array $variables = [],
        ?string $channelId = null,
        string $language = 'es',
    ): array {
        return $this->client->post('/api/v1/messages/template', array_filter([
            'contact_id' => $contactId,
            'template' => $template,
            'language' => $language,
            'variables' => $variables,
            'channel_id' => $channelId,
        ], static fn (mixed $valor): bool => $valor !== null));
    }

    /**
     * Texto libre. Exige que la ventana de 24 h este abierta.
     *
     * Si no lo esta, la API responde 422 `window_closed` en vez de aceptarlo y
     * perderlo despues: un 202 que no llega a ninguna parte es peor que el 422.
     *
     * @return array<string, mixed>
     */
    public function sendFreeform(string $contactId, string $body, ?string $channelId = null): array
    {
        return $this->client->post('/api/v1/messages/freeform', array_filter([
            'contact_id' => $contactId,
            'body' => $body,
            'channel_id' => $channelId,
        ], static fn (mixed $valor): bool => $valor !== null));
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    public function list(array $filters = []): array
    {
        return $this->client->get('/api/v1/messages', $filters);
    }

    /**
     * @return array<string, mixed>
     */
    public function find(string $id): array
    {
        return $this->client->get('/api/v1/messages/'.$id);
    }
}
