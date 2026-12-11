<?php

declare(strict_types=1);

namespace Avisa\Sdk;

use Avisa\Sdk\Exceptions\ApiError;
use Avisa\Sdk\Exceptions\TransportFailure;
use Avisa\Sdk\Http\CurlTransport;
use Avisa\Sdk\Http\Request;
use Avisa\Sdk\Http\Response;
use Avisa\Sdk\Http\Transport;
use Avisa\Sdk\Resources\Contacts;
use Avisa\Sdk\Resources\Events;
use Avisa\Sdk\Resources\Messages;
use Avisa\Sdk\Resources\Scheduled;
use SensitiveParameter;

/**
 * El cliente de la API de Avisa.
 *
 * ```php
 * $avisa = new Avisa($apiKey);
 *
 * $avisa->events()->create([
 *     'type' => 'appointment.scheduled',
 *     'external_id' => '88213',
 *     'occurs_at' => '2026-09-15T10:00:00-05:00',
 *     'contact' => ['phone' => '+51987654321', 'external_id' => 'DNI-40123456'],
 *     'data' => ['sede' => 'SEDE-SURCO', 'direccion' => 'Av. Primavera 123'],
 * ]);
 * ```
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * LO QUE ESTE SDK HACE Y QUE CASI NADIE HACE BIEN A MANO
 *
 * No es ahorrar dos lineas de curl. Son tres cosas concretas:
 *
 *   1. El reintento conserva la `Idempotency-Key`. Es lo que separa «reintentar
 *      un timeout» de «programar el recordatorio dos veces».
 *   2. No reintenta los 4xx de negocio. Volver a mandar un envio que fallo por
 *      falta de consentimiento no cambia nada y consume cupo.
 *   3. El retroceso lleva ruido. Cuando la API devuelve 429 no le pasa a una
 *      peticion, le pasa a todas: con retroceso exacto todas vuelven a la vez.
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * ES SEGURO REINTENTAR CUALQUIER ESCRITURA, y esa es toda la propuesta: la API
 * exige idempotencia en todas ellas, y aqui la clave se fija antes del primer
 * intento y no cambia. Un timeout deja de ser una decision dificil.
 */
final class Avisa
{
    private readonly Config $config;

    private readonly Transport $transport;

    private readonly RetryPolicy $retries;

    public function __construct(
        #[SensitiveParameter]
        string|Config $apiKey,
        ?Transport $transport = null,
        ?RetryPolicy $retries = null,
    ) {
        $this->config = $apiKey instanceof Config ? $apiKey : new Config($apiKey);
        $this->transport = $transport ?? new CurlTransport;
        $this->retries = $retries ?? new RetryPolicy;
    }

    public function events(): Events
    {
        return new Events($this);
    }

    public function contacts(): Contacts
    {
        return new Contacts($this);
    }

    public function messages(): Messages
    {
        return new Messages($this);
    }

    public function scheduled(): Scheduled
    {
        return new Scheduled($this);
    }

    public function config(): Config
    {
        return $this->config;
    }

    /**
     * Una lectura. No lleva clave de idempotencia porque no cambia nada.
     *
     * @param  array<string, string>  $query
     * @return array<string, mixed>
     *
     * @throws ApiError
     * @throws TransportFailure
     */
    public function get(string $path, array $query = []): array
    {
        return $this->send(new Request('GET', $path, query: $query), null)->json();
    }

    /**
     * Una escritura.
     *
     * `$idempotency` se puede omitir y entonces se genera al azar, pero
     * derivarla del hecho —`Idempotency::forEvent('appointment.scheduled',
     * '88213')`— protege ademas del reintento de mañana, cuando un cron
     * reprocesa la cola de ayer.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws ApiError
     * @throws TransportFailure
     */
    public function post(string $path, array $body, ?Idempotency $idempotency = null): array
    {
        return $this->send(new Request('POST', $path, $body), $idempotency ?? Idempotency::random())->json();
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws ApiError
     * @throws TransportFailure
     */
    public function patch(string $path, array $body, ?Idempotency $idempotency = null): array
    {
        return $this->send(new Request('PATCH', $path, $body), $idempotency ?? Idempotency::random())->json();
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws ApiError
     * @throws TransportFailure
     */
    public function delete(string $path, array $body = [], ?Idempotency $idempotency = null): array
    {
        return $this->send(
            new Request('DELETE', $path, $body === [] ? null : $body),
            $idempotency ?? Idempotency::random(),
        )->json();
    }

    /**
     * El bucle de intentos.
     *
     * La peticion se construye UNA vez, con su clave dentro, y es la misma
     * instancia la que se reintenta. Si se reconstruyera en cada vuelta, la
     * clave cambiaria y la idempotencia dejaria de proteger justo en el caso
     * para el que existe.
     *
     * @throws ApiError
     * @throws TransportFailure
     */
    public function send(Request $request, ?Idempotency $idempotency): Response
    {
        $peticion = new Request(
            $request->method,
            $request->path,
            $request->body,
            $request->query,
            $this->headersFor($idempotency, $request),
        );

        $intento = 1;

        while (true) {
            try {
                $respuesta = $this->transport->send($peticion, $this->config);
            } catch (TransportFailure $e) {
                if (! $this->retries->shouldRetryTransport($intento)) {
                    throw $e;
                }

                usleep($this->retries->waitMicroseconds($intento));
                $intento++;

                continue;
            }

            if ($respuesta->successful()) {
                return $respuesta;
            }

            $error = ApiError::from($respuesta);

            if (! $this->retries->shouldRetry($error, $intento)) {
                throw $error;
            }

            usleep($this->retries->waitMicroseconds($intento, $respuesta));
            $intento++;
        }
    }

    /**
     * @return array<string, string>
     */
    private function headersFor(?Idempotency $idempotency, Request $request): array
    {
        $cabeceras = array_merge([
            'Authorization' => 'Bearer '.$this->config->apiKey,
            'Accept' => 'application/json',
            'User-Agent' => $this->config->userAgent,
        ], $request->headers);

        if ($request->body !== null) {
            $cabeceras['Content-Type'] = 'application/json';
        }

        if ($idempotency instanceof Idempotency) {
            $cabeceras['Idempotency-Key'] = $idempotency->value;
        }

        return $cabeceras;
    }
}
