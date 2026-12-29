# AirSpainSimConnect en la web

Es la parte servidor del listener AirSpainSimConnect, más el botón **Iniciar vuelo** y el popup de emparejar en `/dashboard/flight`. El contrato que sigue la API es `docs/api.md` del repositorio del listener.

## Qué añade

| Pieza | Archivos |
|---|---|
| API del listener (`/api/pair`, `/api/sync`, `/api/broadcasting/auth`, `/api/trackings/{id}/accept\|telemetry\|report`, `DELETE /api/device`) | `routes/api.php`, `app/Http/Controllers/SimConnect/SimConnectApiController.php` |
| Rutas del panel para la página de reservas (código de emparejamiento, PCs, Iniciar vuelo, estado, cancelar, terminar) | `routes/dashboard.php`, `app/Http/Controllers/SimConnect/SimConnectDashboardController.php` |
| Lógica | `app/service/impl/SimConnectPairingService.php`, `app/service/impl/SimConnectTrackingService.php` (con sus interfaces) |
| Tablas | `database/migrations/2026_12_29_000001_create_simconnect_tables.php`: `sim_devices`, `sim_pairing_codes`, `flight_trackings`, `flight_tracking_samples`, `flight_tracking_events` y `flight_tracking_reports` |
| Seguridad | Middlewares `simconnect.device` (solo el token de un PC no revocado; el token de `/api/login` de un piloto no vale) y `simconnect.version` (426). Límites de intentos en `AppServiceProvider` |
| Tarea programada | `simconnect:maintain` cada minuto: un despertar sin respuesta en 20 s pasa a `failed`, un vuelo sin datos durante 6 h pasa a `abandoned`, y se borran los códigos viejos |
| Botón y popup | `resources/js/components/simconnect/*`, `resources/js/pages/DashboardFlightDispatch.tsx` |
| Textos (i18n) | `lang/{es,en,fr,de}.json`, claves `simconnect.*`. La página las recibe en el prop `simconnect.texts` (`app/service/impl/SimConnectTexts.php`) |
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

1. En `/dashboard/flight`, con la reserva **despachada**, aparece **Iniciar vuelo** abajo a la derecha.
2. Si el piloto no tiene ningún PC emparejado, se abre el **popup** con un código de un solo uso (5 minutos). El piloto lo escribe en AirSpainSimConnect. El popup detecta el emparejamiento y vuelve a pulsar Iniciar vuelo por él.
3. Si AirSpainSimConnect no está conectado, o el simulador no está abierto, lo dice y **no** inicia el vuelo. Si hay varios PCs con el simulador abierto, pregunta cuál.
4. Una vez iniciado, muestra "Esperando a AirSpainSimConnect…", después "Conectado, siguiendo el vuelo · Fase: crucero", y al final "Vuelo completado". Mientras tanto ofrece **Terminar vuelo** y **Cancelar seguimiento**.
5. El enlace **PCs emparejados** lista los PCs y permite desemparejarlos. El listener vuelve entonces a pedir el código.

## Decisiones y límites (léelo)

- **El popup muestra el código, no lo pide.** El enunciado dice que el popup "solicitará el código al usuario". Lo he hecho según el contrato que aprobaste: la web genera el código y el piloto lo escribe en AirSpainSimConnect, que tiene la caja de texto. Así el listener nunca necesita la contraseña. Si querías el sentido contrario (el listener muestra un código y el piloto lo escribe en la web), dímelo: cambia el contrato.
- **Posición del botón.** "Eliminar Reserva" lo dibuja el componente `FlightDispatch` de `@cristian9751/sky-portal-component-library`. No he podido instalar ni ver esa librería: es un paquete privado de GitHub Packages. Por eso el botón va en una fila propia **debajo** del componente, alineada a la derecha. Para ponerlo en la **misma fila** que "Eliminar Reserva", añade a `FlightDispatch` un prop, por ejemplo `footerActions?: ReactNode`, que se pinte en esa fila en el lado opuesto, y pásale `<StartFlightPanel …/>`.
- **i18n.** Los textos están en los `lang/*.json` de la web (claves `simconnect.*`, en es, en, fr y de) y salen del idioma de Laravel (`APP_LOCALE`). Si el `LangProvider` de la librería permite cambiar de idioma en el navegador y expone su propia función de traducción, conviene usarla en `StartFlightPanel`. No he podido ver su API.
- **El frontend no está compilado aquí**, porque falta la librería privada. Comprobé los tipos de los archivos nuevos y de la página con TypeScript en modo `strict`, sustituyendo la librería por una declaración vacía, y no hay errores. Falta `npm run build` y verlo en el navegador.
- **Probado con SQLite, no con MySQL.** Las migraciones usan tipos estándar (`json`, `timestamp(3)` y `ulid`).
- **Los datos son del piloto.** Un PC que el mismo piloto vuelve a emparejar puede entregar los datos pendientes de su vuelo. Así se cumple la regla del 401: los datos se envían solo si vuelve a emparejar el mismo piloto.
- **409 `missing_events`.** Se pide una vez (`report_missing_rounds`). Después el parte se acepta y se marca `needs_review`, igual que cuando hay eventos `lost` o `rejected`.

## Probarlo sin Windows ni simulador

Con la herramienta del repositorio del listener: es el mismo listener que el programa de Windows, pero alimentado por un vuelo grabado.

```bash
dotnet run -c Release --project tools/AirSpain.Cli -- live --server https://prueba.air-spain.es/api --code XXXX-XXXX --replay hop-sintetico.jsonl.gz --speed 20
```

Saca el código desde el popup, y luego pulsa **Iniciar vuelo** en la web. Así lo probé aquí contra esta misma rama: emparejar, despertar, 16 eventos, 9 muestras y parte aceptado, con el vuelo `completed`.
