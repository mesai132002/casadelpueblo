<?php

namespace App\Microsites;

use Closure;
use InvalidArgumentException;

/**
 * Registro central de micrositios-plantilla.
 *
 * Cada micrositio (módulo) se registra a sí mismo (normalmente desde el boot()
 * de su ServiceProvider) indicando su clave, una etiqueta legible y el origen
 * de su manifiesto de campos editables. El CMS y el resolutor de front consultan
 * este registro para saber qué campos existen y cuáles son sus valores por
 * defecto.
 *
 * El manifiesto es un array plano de definiciones de campo. Cada campo:
 *   - 'key'           string  Identificador, p. ej. "inicio.hero.heading".
 *   - 'type'          string  text|textarea|richtext|url|image|video.
 *   - 'label'         string  Etiqueta mostrada en el CMS.
 *   - 'group'         string  Agrupación en el formulario, p. ej. "Inicio · Hero".
 *   - 'default_lang'  ?string Clave de traducción para el valor por defecto (texto).
 *   - 'default_asset' ?string Ruta asset() para el valor por defecto (imagen/video).
 *   - 'default'       ?string Valor literal por defecto (alternativa a las dos anteriores).
 *   - 'help'          ?string Texto de ayuda opcional.
 */
class MicrositeRegistry
{
    /**
     * @var array<string, array{label: string, schema: Closure(): array<int, array<string, mixed>>, previewUrl: ?Closure(string): ?string}>
     */
    private array $microsites = [];

    /**
     * Registra un micrositio.
     *
     * @param  array|Closure():array<int, array<string, mixed>>|class-string  $schema
     *                                                                                 Manifiesto de campos: array directo, closure que lo devuelve, o
     *                                                                                 nombre de clase con un método estático fields().
     * @param  Closure(string): ?string|null  $previewUrl
     *                                                     Resolutor opcional página => URL pública para la vista previa del
     *                                                     CMS. Recibe la clave de página del manifiesto (p. ej. "inicio") y
     *                                                     devuelve su URL, o null si esa página no tiene vista previa. Lo
     *                                                     provee el módulo porque solo él conoce sus rutas.
     * @param  array{public: string, preview: string}|null  $previewLinks
     *                                                                     Prefijos de ruta público y de vista previa del micrositio, p. ej.
     *                                                                     ['public' => 'CentroHistorico', 'preview' => 'vista-previa/centrohistorico'].
     *                                                                     Si se indica, MicrositePreviewMode reescribe los enlaces internos
     *                                                                     (que apuntan al sitio público) hacia la vista previa, para poder
     *                                                                     navegar entre páginas sin salir de ella.
     */
    public function register(string $key, string $label, array|Closure|string $schema, ?Closure $previewUrl = null, ?array $previewLinks = null): void
    {
        $this->microsites[$key] = [
            'label' => $label,
            'schema' => $this->normalizeSchema($schema),
            'previewUrl' => $previewUrl,
            'previewLinks' => $previewLinks,
        ];
    }

    /**
     * Prefijos de ruta público/preview del micrositio (o null si no se registraron).
     *
     * @return array{public: string, preview: string}|null
     */
    public function previewLinks(string $key): ?array
    {
        return $this->microsites[$key]['previewLinks'] ?? null;
    }

    /**
     * URL pública de la vista previa de una página del micrositio (o null si no
     * hay resolutor registrado o la página no tiene vista previa).
     */
    public function previewUrl(string $key, string $page): ?string
    {
        $resolver = $this->microsites[$key]['previewUrl'] ?? null;

        return $resolver ? $resolver($page) : null;
    }

    public function has(string $key): bool
    {
        return isset($this->microsites[$key]);
    }

    public function label(string $key): ?string
    {
        return $this->microsites[$key]['label'] ?? null;
    }

    /**
     * Lista de definiciones de campo del micrositio (array plano).
     *
     * @return array<int, array<string, mixed>>
     */
    public function fields(string $key): array
    {
        if (! $this->has($key)) {
            return [];
        }

        return $this->dedupe(($this->microsites[$key]['schema'])());
    }

    /**
     * Deduplica campos por 'key' conservando el último (así un @msText escaneado
     * del blade prevalece sobre el campo homónimo derivado de un archivo de
     * idioma durante una migración gradual). Descarta entradas sin 'key'.
     *
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    private function dedupe(array $fields): array
    {
        $byKey = [];

        foreach ($fields as $field) {
            if (! isset($field['key'])) {
                continue;
            }

            $byKey[$field['key']] = $field;
        }

        return array_values($byKey);
    }

    /**
     * Campos indexados por su 'key'.
     *
     * @return array<string, array<string, mixed>>
     */
    public function fieldsByKey(string $key): array
    {
        $indexed = [];

        foreach ($this->fields($key) as $field) {
            if (isset($field['key'])) {
                $indexed[$field['key']] = $field;
            }
        }

        return $indexed;
    }

    /**
     * @return array<int, string>
     */
    public function keys(): array
    {
        return array_keys($this->microsites);
    }

    /**
     * @param  array|Closure():array<int, array<string, mixed>>|class-string  $schema
     * @return Closure(): array<int, array<string, mixed>>
     */
    private function normalizeSchema(array|Closure|string $schema): Closure
    {
        if ($schema instanceof Closure) {
            return $schema;
        }

        if (is_array($schema)) {
            return static fn (): array => $schema;
        }

        // class-string con método estático fields()
        if (is_string($schema) && method_exists($schema, 'fields')) {
            return static fn (): array => $schema::fields();
        }

        throw new InvalidArgumentException(
            'Manifiesto de micrositio inválido: se esperaba array, Closure o clase con fields().'
        );
    }
}
