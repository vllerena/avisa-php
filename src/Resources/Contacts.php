<?php

declare(strict_types=1);

namespace Avisa\Sdk\Resources;

use Avisa\Sdk\Avisa;

/**
 * Contactos y su consentimiento (§7.2, §7.3).
 */
final readonly class Contacts
{
    public function __construct(
        private Avisa $client,
    ) {}

    /**
     * Crea el contacto, o devuelve el que ya existia.
     *
     * No es un error que exista: se resuelve por la cascada del §7.2
     * —external_id, bsuid, telefono— y devuelve 200 en vez de 409, para que el
     * sistema que integra no tenga que implementar «buscar y si no crear» con
     * su condicion de carrera.
     *
     * @param  array<string, mixed>  $contact
     * @return array<string, mixed>
     */
    public function create(array $contact): array
    {
        return $this->client->post('/api/v1/contacts', $contact);
    }

    /**
     * @param  array<string, string>  $filters  external_id, phone, cursor, limit
     * @return array<string, mixed>
     */
    public function list(array $filters = []): array
    {
        return $this->client->get('/api/v1/contacts', $filters);
    }

    /**
     * @return array<string, mixed>
     */
    public function find(string $id): array
    {
        return $this->client->get('/api/v1/contacts/'.$id);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    public function update(string $id, array $changes): array
    {
        return $this->client->patch('/api/v1/contacts/'.$id, $changes);
    }

    /**
     * Registra un consentimiento.
     *
     * `evidence` es obligatoria y no es burocracia: es lo unico que se puede
     * enseñar ante la ANPD cuando alguien reclama. Que texto se mostro, cuando
     * y donde.
     *
     * @param  list<string>  $categories
     * @param  array<string, mixed>  $evidence
     * @return array<string, mixed>
     */
    public function grantConsent(string $id, array $categories, string $source, array $evidence): array
    {
        return $this->client->post('/api/v1/contacts/'.$id.'/consent', [
            'categories' => $categories,
            'source' => $source,
            'evidence' => $evidence,
        ]);
    }

    /**
     * Revoca. Sin categorias, revoca las dos.
     *
     * @param  list<string>  $categories
     * @return array<string, mixed>
     */
    public function revokeConsent(string $id, array $categories = []): array
    {
        return $this->client->delete(
            '/api/v1/contacts/'.$id.'/consent',
            $categories === [] ? [] : ['categories' => $categories],
        );
    }
}
