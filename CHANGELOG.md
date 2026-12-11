# Cambios

Versionado semántico. Mientras la versión sea 0.x, una versión menor puede
traer cambios incompatibles; se anuncian aquí.

## 0.1.0 · 2026-12-11

Primera versión publicada.

- `events()->create()` con `Idempotency-Key` que se conserva entre reintentos.
- Reintentos con retroceso para errores transitorios (429, 5xx y fallos de red).
- `events()`: crear, consultar y ver los runs que disparó un evento.
- `contacts()`: crear, listar, consultar, actualizar y registrar o revocar
  consentimiento.
- `messages()`: enviar plantilla o texto libre, listar y consultar.
- `scheduled()`: listar programados y cancelarlos por `cancel_token`.
- `Webhooks\SignatureVerifier`: verifica `X-Avisa-Signature` con su
  `X-Avisa-Timestamp` y acepta las dos firmas durante una rotación de secreto.
  `X-Avisa-Delivery` trae el id `whd_…`, el mismo que el `id` del cuerpo.
- `Transport` como interfaz para usar tu propio cliente HTTP.
