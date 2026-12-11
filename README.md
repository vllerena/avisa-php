# SDK de PHP de Avisa

Reporta hechos de negocio; Avisa decide qué mensaje de WhatsApp
corresponde, cuándo sale y cuánto cuesta.

```bash
composer require stackealabs/avisa-php
```

Sin dependencias. Solo PHP 8.2+, `ext-curl` y `ext-json`.

## Lo mínimo

```php
use Avisa\Sdk\Avisa;

$avisa = new Avisa($_ENV['AVISA_API_KEY']);

$avisa->events()->create([
    'type' => 'appointment.scheduled',
    'external_id' => '88213',
    'occurs_at' => '2026-09-15T10:00:00-05:00',
    'contact' => ['phone' => '+51987654321', 'external_id' => 'DNI-40123456'],
    'workspace_external_id' => 'SEDE-SURCO',
    'data' => ['sede' => 'Surco', 'direccion' => 'Av. Primavera 123'],
]);
```

Eso es todo. Qué recordatorios se programan, con qué plantilla y a qué hora lo
decide el playbook activo de tu cuenta — se cambia sin tocar este código.

## Por qué usar esto en vez de `curl`

Son tres cosas, y las tres se implementan mal a mano:

**1 · El reintento conserva la `Idempotency-Key`.** Es la razón principal de que
este paquete exista. Un timeout no te dice si la operación ocurrió: la petición
pudo llegar, ejecutarse entera y perderse solo la respuesta. Si reintentas con
una clave nueva, el recordatorio se programa **dos veces**. El código ingenuo
funciona el 99,9 % de las veces —solo falla con timeout— y cuando falla nadie lo
relaciona con el reintento: lo que se ve es una paciente quejándose de que
recibió el mismo mensaje dos veces.

**2 · No reintenta los errores de negocio.** Volver a mandar un envío que falló
por falta de consentimiento no cambia el resultado y consume cupo. Solo se
reintentan 429, 5xx y los fallos de red.

**3 · El retroceso lleva ruido.** Cuando la API devuelve 429 no le pasa a una
petición: le pasa a todas las que tienes en vuelo. Con retroceso exacto, todas
reintentan en el mismo instante y vuelven a tumbar lo que se estaba recuperando.

## La clave de idempotencia

Por defecto se deriva de `type` y `external_id`:

```php
Idempotency::forEvent('appointment.scheduled', '88213')
```

Eso te protege además del reintento de **mañana** — cuando un cron reprocesa la
cola de ayer y vuelve a reportar lo mismo. Es una razón para mandar siempre el
identificador del hecho en tu sistema. Sin `external_id` la clave sale aleatoria
y solo protege de esa llamada.

## Errores

```php
use Avisa\Sdk\Exceptions\ApiError;
use Avisa\Sdk\Exceptions\TransportFailure;

try {
    $avisa->messages()->sendFreeform($contactId, 'Su resultado ya está listo.');
} catch (ApiError $e) {
    // La API respondió, y respondió que no.
    match ($e->errorCode) {
        'window_closed'   => /* fuera de la ventana de 24 h: manda una plantilla */,
        'consent_missing' => /* no consintió: no reintentes */,
        default           => throw $e,
    };
} catch (TransportFailure $e) {
    // No hubo respuesta. El SDK ya reintentó; si llegas aquí, se agotaron.
}
```

`$e->errorCode` es contrato. `$e->providerCode` es el código de Meta y **no** lo
es: programar contra el `131047` se rompe el día que Meta lo renumere; contra
`window_closed`, no.

`$e->requestId` va en todos. Es lo que convierte «me da un error y no sé por
qué» en una consulta que se puede responder.

## Webhooks

Verifica siempre la firma antes de creerte nada:

```php
use Avisa\Sdk\Webhooks\SignatureVerifier;

$verificador = new SignatureVerifier($_ENV['AVISA_WEBHOOK_SECRET']);

$crudo = file_get_contents('php://input');

if (! $verificador->verify(
    $crudo,
    $_SERVER['HTTP_X_AVISA_SIGNATURE'] ?? '',
    $_SERVER['HTTP_X_AVISA_TIMESTAMP'] ?? '',
)) {
    http_response_code(401);
    exit;
}

$evento = json_decode($crudo, true);
```

**Firma el cuerpo crudo, no el parseado.** Un `json_decode` seguido de
`json_encode` cambia el orden de las claves y el escapado, y la firma deja de
coincidir sin que nada explique por qué.

El verificador comprueba dos cosas: la firma en tiempo constante —comparar con
`===` filtra por tiempo cuántos bytes acertó quien lo intenta— y que el
timestamp esté dentro de una ventana de cinco minutos, para que nadie pueda
reproducir mañana una entrega capturada hoy.

## Sandbox

Una clave `nxc_test_` recorre toda la máquina de estados sin que salga nada a
WhatsApp. Requiere tener un canal de sandbox aprovisionado.

```php
if ($avisa->config()->isTestKey()) {
    // Enterarse de que producción lleva la clave de pruebas es mucho más
    // barato antes de mandar seis mil mensajes que después.
}
```

## Tu propio cliente HTTP

```php
new Avisa($apiKey, transport: new MiTransporte());
```

`Transport` es una interfaz de un método. Si ya tienes un cliente configurado
—con tu proxy, tus certificados, tu instrumentación—, úsalo: un SDK que impone
el suyo obliga a mantener dos.

## Licencia

MIT. Ver [LICENSE](LICENSE). Los cambios de cada versión están en
[CHANGELOG.md](CHANGELOG.md).
