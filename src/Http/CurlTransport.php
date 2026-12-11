<?php

declare(strict_types=1);

namespace Avisa\Sdk\Http;

use Avisa\Sdk\Config;
use Avisa\Sdk\Exceptions\TransportFailure;

/**
 * El transporte por defecto: curl, sin dependencias.
 */
final class CurlTransport implements Transport
{
    public function send(Request $request, Config $config): Response
    {
        $handle = curl_init();

        $url = $request->url($config->baseUrl);

        // Defensivo, no cosmetico: curl trata una cadena vacia como «no lo
        // cambies» y la peticion saldria como GET sin que nada avise.
        $metodo = $request->method === '' ? 'GET' : $request->method;

        $cabeceras = [];

        foreach ($request->headers as $nombre => $valor) {
            $cabeceras[] = $nombre.': '.$valor;
        }

        $recibidas = [];

        curl_setopt_array($handle, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $config->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => $config->connectTimeoutSeconds,
            CURLOPT_HTTPHEADER => $cabeceras,
            /*
             * NUNCA se desactiva la verificacion del certificado, ni con una
             * opcion de configuracion. Un SDK que la exponga acaba con
             * `verify => false` en el .env de produccion de alguien, y por ahi
             * viaja la API key en claro.
             */
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => function ($ignorado, string $linea) use (&$recibidas): int {
                $partes = explode(':', $linea, 2);

                if (count($partes) === 2) {
                    $recibidas[strtolower(trim($partes[0]))] = trim($partes[1]);
                }

                return strlen($linea);
            },
        ]);

        $cuerpo = $request->encodedBody();

        if ($cuerpo !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $cuerpo);
        }

        $respuesta = curl_exec($handle);
        $estado = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);

        curl_close($handle);

        if ($respuesta === false || $estado === 0) {
            /*
             * Ni siquiera hubo respuesta. Se distingue de un error de la API a
             * proposito: aqui NO se sabe si la operacion llego a ejecutarse, y
             * esa incertidumbre es justo la que hace obligatorio reintentar con
             * la misma clave de idempotencia.
             */
            throw new TransportFailure(
                $error === '' ? 'No hubo respuesta de la API.' : $error,
            );
        }

        return new Response($estado, is_string($respuesta) ? $respuesta : '', $recibidas);
    }
}
