# AirSpain ACARS en la web

Es la parte servidor del listener AirSpain ACARS, más el botón **Iniciar vuelo** y el popup de emparejar en `/dashboard/flight`. El contrato que sigue la API es `docs/api.md` del repositorio del listener.

El programa se llamaba AirSpainSimConnect: ahora es **AirSpain ACARS** (versión 0.2.0 o posterior). Dentro de la web sigue llamándose `simconnect` (rutas, tablas, configuración y claves de texto), así que el contrato con el programa no cambia.

## Qué añade

| Pieza | Archivos |
|---|---|
| API del listener (`/api/pair`, `/api/sync`, `/api/broadcasting/auth`, `/api/trackings/{id}/accept\|telemetry\|report`, `DELETE /api/device`) | `routes/api.php`, `app/Http/Controllers/SimConnect/SimConnectApiController.php` |
| Rutas del panel para la página de reservas (código de emparejamiento, PCs, Iniciar vuelo, estado, cancelar, terminar) | `routes/dashboard.php`, `app/Http/Controllers/SimConnect/SimConnectDashboardController.php` |
| Lógica | `app/service/impl/SimConnectPairingService.php`, `app/service/impl/SimConnectTrackingService.php` (con sus interfaces) |
| Tablas | `database/migrations/2026_12_29_000001_create_simconnect_tables.php`: `sim_devices`, `sim_pairing_codes`, `flight_trackings`, `flight_tracking_samples`, `flight_tracking_events` y `flight_tracking_reports` |
| Seguridad | Middlewares `simconnect.device` (solo el token de un PC no revocado; el token de `/api/login` de un piloto no vale) y `simconnect.version` (426). Límites de intentos en `AppServiceProvider` |
| Tarea programada | `simconnect:maintain` cada minuto: un despertar sin respuesta en 20 s pasa a `failed`, un vuelo sin datos durante 6 h pasa a `abandoned`, y se borran los códigos viejos |
| Pantallas, hechas con los componentes de `@cristian9751/sky-portal-component-library` | `resources/js/components/simconnect/*`, `resources/js/pages/DashboardFlightDispatch.tsx` (fila de abajo: **Eliminar reserva** a la izquierda e **Iniciar vuelo** a la derecha, más el popup de emparejar) y `resources/js/pages/DashboardProfilePage.tsx` (sección **PCs emparejados**) |
| Textos (i18n) | `lang/{es,en,fr,de}.json`, claves `simconnect.*`. Siguen el idioma elegido con el selector de idioma de la librería (`useI18n`), en `resources/js/components/simconnect/i18n.ts`. Un test comprueba que cada texto usado existe en los cuatro idiomas |
| Configuración | `config/simconnect.php` |
| Tests | `tests/Feature/SimConnect/*`: 37 tests |

## Despliegue

```bash
php artisan migrate
```

```bash
npm run build
```

- **Tareas programadas:** comprueba que el cron de Laravel está activo (`* * * * * php artisan schedule:run`). Ya hace falta para `records:delete`.
- **Variables opcionales del `.env`** (sin ellas valen los valores por defecto):
  - `SIMCONNECT_MIN_CLIENT_VERSION`: el listener más antiguo admitido. Los más antiguos reciben 426 y conservan sus datos.
  - `SIMCONNECT_POLL_INTERVAL` (5), `SIMCONNECT_HEARTBEAT_INTERVAL` (60) y `SIMCONNECT_SAMPLE_INTERVAL` (5), en segundos.
  - `SIMCONNECT_ABANDON_AFTER_MINUTES` (360).
  - `SIMCONNECT_KEEP_TRACKING_IF_AWAY_NM`: si pones un valor (por ejemplo `5`), una llegada a más de esas millas del aeropuerto reservado responde `keep_tracking` (repostaje o desvío) y el vuelo sigue. Usa `airports.latitude` y `airports.longitude`. Por defecto está apagado.
- **WebSocket, opcional.** Sin WebSocket el listener funciona completo con polling cada 5 s. Para activarlo con Laravel Reverb o Pusher:
  - `SIMCONNECT_WEBSOCKET=true`;
  - `SIMCONNECT_WS_HOST` y `SIMCONNECT_WS_PORT` (o `REVERB_HOST` y `REVERB_PORT`);
  - `SIMCONNECT_WS_KEY` y `SIMCONNECT_WS_SECRET` (o `REVERB_APP_KEY` y `REVERB_APP_SECRET`);
  - `BROADCAST_CONNECTION=reverb` (o `pusher`).

  El evento `App\Events\SimDeviceSync` avisa al canal `private-simconnect.device.{id}`. Si el aviso falla, el listener se entera en su siguiente consulta.

## Cómo se usa

1. En `/dashboard/flight`, una vez **despachada** la reserva, la fila de abajo muestra **Eliminar reserva** a la izquierda e **Iniciar vuelo** a la derecha. Antes de despachar, la fila es la de siempre de `FlightDispatch`.
2. Si el piloto no tiene ningún PC emparejado, Iniciar vuelo abre el **popup** con un código de un solo uso (5 minutos). El piloto lo escribe en AirSpain ACARS. El popup detecta el emparejamiento e inicia el vuelo solo.
3. Si AirSpain ACARS no está conectado, o el simulador no está abierto, lo dice y **no** inicia el vuelo. Si hay varios PCs con el simulador abierto, pregunta cuál.
4. Una vez iniciado, muestra "Esperando a AirSpain ACARS…", después "Conectado, siguiendo el vuelo · Fase: crucero", y al final "Vuelo completado". Mientras tanto ofrece **Terminar vuelo** y **Cancelar seguimiento**, cada uno con su confirmación.
5. En `/dashboard/profile`, la sección **PCs emparejados** lista los PCs, indica si están conectados y si tienen el simulador abierto, y permite **Desemparejar** (con confirmación) y **Emparejar un PC**. Al desemparejar, el listener vuelve a pedir el código.

## Decisiones y límites (léelo)

- **El popup muestra el código, no lo pide.** Sigue el contrato aprobado: la web genera el código y el piloto lo escribe en AirSpain ACARS, que tiene la caja de texto. Así el listener nunca necesita la contraseña.
- **"Eliminar reserva" en la fila de Iniciar vuelo.** Una vez despachado el vuelo, la página no le pasa `onDeleteBid` a `FlightDispatch` y dibuja la fila ella misma, con los mismos componentes (`Card` y `Button`), el mismo comportamiento (confirmar, "Eliminando…" y el error) y los textos de la librería (`t.dashboard.flightDispatch`). Así Iniciar vuelo queda en el lado opuesto de la misma fila, sin cambiar la librería. Antes de despachar se ve la fila original de la librería.
- **Fallo en la librería: textos de "Eliminar reserva".** En `src/locales/en.json`, `fr.json` y `de.json` de la librería faltan las claves `dashboard.flightDispatch.deleteBid`, `deleteBidConfirm`, `deleteBidConfirmAction`, `deleteBidCancel`, `deletingBid` y `deleteBidFailed`, y el botón de la librería sale vacío en esos idiomas. La fila de SimConnect usa unos textos propios (`simconnect.delete_bid*`) cuando faltan los de la librería. Conviene añadirlos a la librería.
- **Versión de la librería.** La web pide la 3.7.8, que no pude descargar. Lo comprobé con el código del repositorio de la librería (3.8.3): compilado con su `vite build`, `tsc --noEmit` de la web sin errores nuevos y `npm run build` (`vp build`) de la web correcto. Solo uso componentes básicos (`Button`, `Card`, `Dialog`, `AlertDialog` y `Badge`, más `useI18n`), que deberían existir también en la 3.7.8. Ejecuta `npm run build` con tu versión para confirmarlo.
- **Probado con SQLite, no con MySQL.** Las migraciones usan tipos estándar (`json`, `timestamp(3)` y `ulid`).
- **Los datos son del piloto.** Un PC que el mismo piloto vuelve a emparejar puede entregar los datos pendientes de su vuelo. Así se cumple la regla del 401: los datos se envían solo si vuelve a emparejar el mismo piloto.
- **409 `missing_events`.** Se pide una vez (`report_missing_rounds`). Después el parte se acepta y se marca `needs_review`, igual que cuando hay eventos `lost` o `rejected`.

## Probarlo sin Windows ni simulador

Con la herramienta del repositorio del listener: es el mismo listener que el programa de Windows, pero alimentado por un vuelo grabado.

```bash
dotnet run -c Release --project tools/AirSpain.Cli -- live --server https://prueba.air-spain.es/api --code XXXX-XXXX --replay hop-sintetico.jsonl.gz --speed 20
```

Saca el código desde el popup o desde **Perfil → PCs emparejados**, y luego pulsa **Iniciar vuelo** en la web. Así lo probé aquí, en un navegador, contra esta misma rama: el popup mostró el código, el listener se emparejó, el popup inició el vuelo solo, la fila mostró las fases (en puerta, despegue, ascenso, crucero…) y el parte quedó aceptado.
