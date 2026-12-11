<?php

declare(strict_types=1);

namespace Avisa\Sdk\Http;

use Avisa\Sdk\Config;
use Avisa\Sdk\Exceptions\TransportFailure;

/**
 * Como salen las peticiones.
 *
 * Es una interfaz y no una llamada directa a curl por dos motivos que no son la
 * elegancia:
 *
 *   · Quien integra ya tiene un cliente HTTP configurado —con su proxy, sus
 *     certificados, su instrumentacion— y un SDK que impone el suyo obliga a
 *     mantener dos.
 *   · Se puede probar contra la API de verdad sin levantar un servidor, que es
 *     como estan escritos los tests de este SDK.
 *
 * La implementacion por defecto usa curl y no trae dependencias: un SDK que
 * arrastre Guzzle le impone una version a todo el proyecto del cliente.
 */
interface Transport
{
    /**
     * @throws TransportFailure si no hubo respuesta
     */
    public function send(Request $request, Config $config): Response;
}
