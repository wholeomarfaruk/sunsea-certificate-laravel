<?php

namespace App\Support;

use App\Enums\Certificate\Type;

/**
 * Certificate designs, read from resources/certificate-templates/{type}/{version}.json
 * (e.g. welder/v1.json). These files are the only source: developers change
 * them and deploy. Each version file holds:
 *
 *  title       — display name
 *  background  — blank certificate image, relative to public/
 *  settings    — template settings admins fill in once (signatures, QR, …)
 *  form        — {sections: [{title, autofill?, fields: [{name, label, type, source?}]}]}
 *  pdf         — PDF layout (see pdfLayout())
 *
 * A version is never edited once certificates use it: copy it to the next
 * version (v1 → v2) and change that. New certificates use the latest version;
 * each certificate keeps the version it was made with (template_version).
 */
class CertificateSchema
{
    /** Versions available for a type, oldest first: ['v1', 'v2', …]. */
    public static function versions(Type $type): array
    {
        return once(function () use ($type) {
            $versions = array_map(
                fn ($path) => pathinfo($path, PATHINFO_FILENAME),
                glob(resource_path("certificate-templates/{$type->value}/v*.json")) ?: []
            );
            natsort($versions);

            return array_values($versions);
        });
    }

    public static function latest(Type $type): ?string
    {
        $versions = self::versions($type);

        return $versions ? end($versions) : null;
    }

    /** A version that exists for the type: the one asked for, else the latest. */
    public static function resolve(Type $type, ?string $version = null): ?string
    {
        return in_array($version, self::versions($type), true) ? $version : self::latest($type);
    }

    /** The whole version file. */
    public static function config(Type $type, ?string $version = null): array
    {
        $version = self::resolve($type, $version);

        return $version ? (self::read("{$type->value}/{$version}.json") ?? []) : [];
    }

    public static function form(Type $type, ?string $version = null): array
    {
        return self::config($type, $version)['form'] ?? ['sections' => []];
    }

    /** Template setting fields: [{key, label, type}, …]. */
    public static function settingFields(Type $type, ?string $version = null): array
    {
        return self::config($type, $version)['settings'] ?? [];
    }

    /** Blank background image, relative to public/. */
    public static function background(Type $type, ?string $version = null): ?string
    {
        return self::config($type, $version)['background'] ?? null;
    }

    /**
     * PDF layout. Empty = no PDF for that version.
     *
     * Shape: {page: {orientation: L|P}, font, font_size, color, date_format,
     *         texts: [{value, text?, x, y, font?, size?, color?, align?, format?,
     *                  date_format?, wrap?, max_width?, line_height?}],
     *         images: [{value, x, y, w, h, fit?: contain|cover}]}
     * Coordinates are pixels on the background image; text y is the baseline
     * (x is the centre / right edge with align center / right).
     * `value` is "data.<field>" / "settings.<key>", or a list tried in order;
     * `text` is printed when the value is empty.
     */
    public static function pdfLayout(Type $type, ?string $version = null): array
    {
        return self::config($type, $version)['pdf'] ?? [];
    }

    /** All fields of a form schema, flattened: [name => field]. */
    public static function fields(array $schema): array
    {
        return collect($schema['sections'] ?? [])
            ->flatMap(fn ($section) => $section['fields'] ?? [])
            ->filter(fn ($field) => filled($field['name'] ?? null))
            ->keyBy('name')
            ->all();
    }

    protected static function read(string $file): ?array
    {
        return once(function () use ($file) {
            $path = resource_path("certificate-templates/{$file}");
            if (! is_file($path)) {
                return null;
            }

            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded) ? $decoded : null;
        });
    }
}
