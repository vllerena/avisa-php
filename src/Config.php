<?php

declare(strict_types=1);

namespace Avisa\Sdk;

use SensitiveParameter;

/**
 * Como se conecta el SDK.
 *
 * La API key va en un `SensitiveParameter` para que no aparezca en una traza
 * de excepcion. Es la misma razon por la que el sistema no la loguea nunca: un
 * volcado de pila con una credencial dentro es una credencial filtrada.
 */
final class Config
{
    public const DEFAULT_BASE_URL = 'https://avisa.stackealabs.com';

    public function __construct(
        #[SensitiveParameter]
        public readonly string $apiKey,
        public readonly string $baseUrl = self::DEFAULT_BASE_URL,
        public readonly int $timeoutSeconds = 30,
        public readonly int $connectTimeoutSeconds = 10,
        public readonly string $userAgent = 'avisa-sdk-php/1.0',
    ) {}

    /**
     * Si la clave es de sandbox.
     *
     * Se expone para que quien integra pueda comprobarlo desde su codigo antes
     * de una campaña: enterarse de que produccion lleva la clave de pruebas es
     * mucho mas barato antes de mandar seis mil mensajes que despues.
     */
    public function isTestKey(): bool
    {
        // `avs_test_` desde el rebrand a Avisa; `nxc_test_` las de antes, que
        // siguen valiendo.
        return str_starts_with($this->apiKey, 'avs_test_') || str_starts_with($this->apiKey, 'nxc_test_');
    }
}
