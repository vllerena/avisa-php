<?php

declare(strict_types=1);

namespace Avisa\Sdk\Exceptions;

/**
 * No hubo respuesta: red caida, DNS, timeout.
 *
 * ═══════════════════════════════════════════════════════════════════════════
 * ESTO NO SIGNIFICA QUE LA OPERACION NO OCURRIERA
 *
 * Es la diferencia importante con `ApiError`. Un 422 es una respuesta: la API
 * lo recibio y decidio. Un timeout no dice nada — la peticion pudo llegar,
 * ejecutarse entera y perderse solo la respuesta.
 *
 * Por eso reintentar es obligatorio y reintentar CON LA MISMA clave de
 * idempotencia es lo unico que hace que sea seguro.
 * ═══════════════════════════════════════════════════════════════════════════
 */
final class TransportFailure extends AvisaException {}
