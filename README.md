# DevBox — Caja de Herramientas para Programadores (Laravel 13)

Aplicación web construida con **Laravel 13** que reúne utilidades diarias para programadores en un único panel moderno (modo oscuro y claro, atajo rápido `Ctrl+K`, persistencia con SQLite y sin necesidad de compilar assets con Node/Vite).

## Herramientas incluidas

- **Inicio / Panel principal**: resumen diario, tareas pendientes, últimos slugs y filtro por categoría.
- **Generador de Slugs**: convierte frases en slugs con `Str::slug()`, soporta separadores (`-`, `_`, `.`), longitud máxima, prefijo/sufijo, eliminación de *stop words* en español, variantes de nomenclatura (`kebab-case`, `snake_case`, `SCREAMING_SNAKE_CASE`, `camelCase`, `PascalCase`, `Title Case`) e historial en SQLite.
- **Cronómetro Pomodoro y Tareas**: temporizador SVG configurable (enfoque / descanso corto / descanso largo), sonido con Web Audio API, notificaciones del navegador, mini-temporizador persistente en la barra lateral al cambiar de herramienta, CRUD de tareas pendientes con prioridades y estadísticas de los últimos 7 días en SQLite.
- **Grabadora de Voz**: graba audio desde el micrófono con forma de onda en vivo (`MediaRecorder` + `Web Audio API`), permite subir audios existentes, guarda los archivos en `storage/app/private/voice-notes`, streaming seguro/descarga, edición de título/transcripción y **3 modos gratuitos de transcripción**: Web Speech API (en vivo), Whisper en el navegador (`@huggingface/transformers` + WASM) y Whisper local en servidor (`faster-whisper` / `whisper` CLI).
- **Formateador y Validador JSON**: pretty print (2/4 espacios o tab), minificar, ordenar claves, métricas y descarga `.json`.
- **Codificador Base64, URL y HTML Entities**: soporte completo UTF-8 e inspector de query parameters.
- **Generador de Hash, UUID/ULID y Contraseñas**: UUID v4, ULID, hashes PHP (`MD5`, `SHA-1`, `SHA-256`, `SHA-512`, `CRC32B`, `bcrypt`), verificador bcrypt y generador local de contraseñas seguras.
- **Decodificador JWT**: decodificación 100% local en el navegador con indicador de vigencia/expiración.
- **Probador Regex**: resaltado en vivo, grupos de captura y presets habituales.
- **Timestamp Unix y Constructor Cron**: reloj Unix en vivo, conversor bidireccional y generador rápido para Laravel Schedule.
- **Comparador Diff**: comparación línea por línea (algoritmo LCS).
- **Colores y Contraste WCAG**: conversor HEX / RGB / HSL, variable CSS y comprobador AA/AAA.
- **Editor Markdown**: vista previa en vivo, exportación a HTML y autoguardado en `localStorage`.

## Puesta en marcha

Desde tu terminal habitual (con PHP >= 8.3 y Composer instalados):

```bash
git clone <url-de-tu-repositorio>
cd dev-toolbox
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Después abre `http://localhost:8000` en tu navegador.

## Ejecutar tests

```bash
php artisan test --filter=DevBoxTest
```
