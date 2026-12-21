<?php

namespace App\Support;

class ToolRegistry
{
    /**
     * Catálogo central de herramientas disponibles en DevBox.
     *
     * @return array<int, array{
     *     id: string,
     *     name: string,
     *     short_name: string,
     *     description: string,
     *     category: string,
     *     route: string,
     *     icon: string,
     *     badge: string|null,
     *     keywords: string
     * }>
     */
    public static function all(): array
    {
        return [
            [
                'id' => 'slug',
                'name' => 'Generador de Slugs',
                'short_name' => 'Slug',
                'description' => 'Convierte frases en URLs limpias (slugs), elimina stop words y genera variantes camelCase, snake_case o PascalCase.',
                'category' => 'Texto y Datos',
                'route' => 'tools.slug',
                'icon' => 'link',
                'badge' => 'Popular',
                'keywords' => 'slug url frase kebab snake camel pascal texto seo',
            ],
            [
                'id' => 'pomodoro',
                'name' => 'Pomodoro y Tareas',
                'short_name' => 'Pomodoro',
                'description' => 'Cronómetro de productividad con ciclos de enfoque/descanso, lista de tareas pendientes y estadísticas persistidas en SQLite.',
                'category' => 'Productividad',
                'route' => 'tools.pomodoro',
                'icon' => 'timer',
                'badge' => 'En vivo',
                'keywords' => 'pomodoro cronometro temporizador tareas pendientes productividad enfoque',
            ],
            [
                'id' => 'voice',
                'name' => 'Grabadora de Voz',
                'short_name' => 'Grabadora',
                'description' => 'Graba notas de voz con forma de onda en vivo, guarda los audios en el servidor (Laravel Storage) y transcribe en tiempo real gratis desde el navegador.',
                'category' => 'Productividad',
                'route' => 'tools.voice',
                'icon' => 'mic',
                'badge' => 'Nuevo',
                'keywords' => 'grabadora voz audio microfono nota transcribir transcripcion speech whisper',
            ],
            [
                'id' => 'json',
                'name' => 'Formateador JSON',
                'short_name' => 'JSON',
                'description' => 'Valida, formatea, minifica y ordena claves de objetos JSON con métricas de tamaño y profundidad.',
                'category' => 'Texto y Datos',
                'route' => 'tools.json',
                'icon' => 'braces',
                'badge' => null,
                'keywords' => 'json validar formatear minificar pretty api',
            ],
            [
                'id' => 'encoder',
                'name' => 'Base64, URL y HTML',
                'short_name' => 'Codificador',
                'description' => 'Codifica y decodifica cadenas en Base64 (UTF-8), URLs con inspector de query params y entidades HTML.',
                'category' => 'Codificación y Seguridad',
                'route' => 'tools.encoder',
                'icon' => 'code',
                'badge' => null,
                'keywords' => 'base64 url encode decode html entities query params utf8',
            ],
            [
                'id' => 'generator',
                'name' => 'Hash, UUID y Claves',
                'short_name' => 'Generador',
                'description' => 'Genera UUID v4, ULID, contraseñas seguras y hashes criptográficos (MD5, SHA-1, SHA-256, SHA-512, bcrypt) desde Laravel.',
                'category' => 'Codificación y Seguridad',
                'route' => 'tools.generator',
                'icon' => 'shield',
                'badge' => null,
                'keywords' => 'hash md5 sha256 sha512 bcrypt uuid ulid password contraseña',
            ],
            [
                'id' => 'jwt',
                'name' => 'Decodificador JWT',
                'short_name' => 'JWT',
                'description' => 'Inspecciona Header y Payload de tokens JWT localmente en el navegador con verificación de expiración.',
                'category' => 'Codificación y Seguridad',
                'route' => 'tools.jwt',
                'icon' => 'key',
                'badge' => null,
                'keywords' => 'jwt token auth bearer header payload exp iat',
            ],
            [
                'id' => 'regex',
                'name' => 'Probador Regex',
                'short_name' => 'Regex',
                'description' => 'Prueba expresiones regulares en tiempo real con resaltado de coincidencias, grupos de captura y presets comunes.',
                'category' => 'Desarrollo',
                'route' => 'tools.regex',
                'icon' => 'regex',
                'badge' => null,
                'keywords' => 'regex expresion regular match grupos patron email ip',
            ],
            [
                'id' => 'timestamp',
                'name' => 'Timestamp y Cron',
                'short_name' => 'Timestamp',
                'description' => 'Convierte marcas Unix (s/ms) a fechas legibles, reloj en vivo y constructor rápido de expresiones Cron.',
                'category' => 'Desarrollo',
                'route' => 'tools.timestamp',
                'icon' => 'clock',
                'badge' => null,
                'keywords' => 'timestamp unix epoch fecha hora utc iso cron schedule',
            ],
            [
                'id' => 'diff',
                'name' => 'Comparador Diff',
                'short_name' => 'Diff',
                'description' => 'Compara dos fragmentos de texto o código línea por línea en vista unificada o lado a lado.',
                'category' => 'Desarrollo',
                'route' => 'tools.diff',
                'icon' => 'diff',
                'badge' => null,
                'keywords' => 'diff comparar texto codigo cambios git merge',
            ],
            [
                'id' => 'colors',
                'name' => 'Colores y Contraste',
                'short_name' => 'Colores',
                'description' => 'Convierte entre HEX, RGB y HSL, copia variables CSS y comprueba contraste de accesibilidad WCAG AA/AAA.',
                'category' => 'UI y Notas',
                'route' => 'tools.colors',
                'icon' => 'palette',
                'badge' => null,
                'keywords' => 'color hex rgb hsl wcag contraste css paletas',
            ],
            [
                'id' => 'markdown',
                'name' => 'Editor Markdown',
                'short_name' => 'Markdown',
                'description' => 'Bloc de notas técnicas en Markdown con vista previa en vivo, exportación a HTML y autoguardado local.',
                'category' => 'UI y Notas',
                'route' => 'tools.markdown',
                'icon' => 'file-text',
                'badge' => null,
                'keywords' => 'markdown md notas readme preview html',
            ],
        ];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function grouped(): array
    {
        $grouped = [];

        foreach (self::all() as $tool) {
            $grouped[$tool['category']][] = $tool;
        }

        return $grouped;
    }
}
