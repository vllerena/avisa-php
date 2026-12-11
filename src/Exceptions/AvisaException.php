<?php

declare(strict_types=1);

namespace Avisa\Sdk\Exceptions;

use RuntimeException;

/**
 * La raiz de todo lo que este SDK lanza.
 *
 * Existe para que quien integra pueda capturar «algo de Avisa» sin
 * enumerar clases, y sin que un `catch (Throwable)` demasiado ancho se trague
 * tambien los errores de su propio sistema.
 */
abstract class AvisaException extends RuntimeException {}
