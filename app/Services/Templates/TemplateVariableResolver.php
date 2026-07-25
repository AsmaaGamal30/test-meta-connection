<?php

namespace App\Services\Templates;

/**
 * Reads and fills the `{{ placeholder }}` markers a saved template carries.
 *
 * Placeholders may sit anywhere in the definition — a card title, a button URL,
 * a receipt order number — so both operations walk the whole structure.
 */
class TemplateVariableResolver
{
    private const PATTERN = '/\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/';

    /**
     * Every distinct variable name used in the definition, first-seen order.
     *
     * @param  array<string, mixed>  $definition
     * @return array<int, string>
     */
    public static function extract(array $definition): array
    {
        $names = [];

        array_walk_recursive($definition, static function (mixed $value) use (&$names): void {
            if (! is_string($value) || ! preg_match_all(self::PATTERN, $value, $matches)) {
                return;
            }

            foreach ($matches[1] as $name) {
                $names[$name] = true;
            }
        });

        return array_keys($names);
    }

    /**
     * A definition ready to send: per-send field edits first, then variable
     * values. That order lets an edited field keep working placeholders.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, string|null>  $overrides
     * @param  array<string, string>  $values
     * @return array<string, mixed>
     */
    public static function compose(array $definition, array $overrides, array $values): array
    {
        return self::substitute(self::applyOverrides($definition, $overrides), $values);
    }

    /**
     * Every editable text field in a definition, as dot-path => current value.
     *
     * This is what lets a sender adjust the wording of one message without
     * editing the saved template, and without the definition having declared a
     * variable for that field up front.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, string>
     */
    public static function leaves(array $definition, string $prefix = ''): array
    {
        $leaves = [];

        foreach ($definition as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            if (is_array($value)) {
                $leaves += self::leaves($value, $path);

                continue;
            }

            if (is_string($value)) {
                $leaves[$path] = $value;
            }
        }

        return $leaves;
    }

    /**
     * Apply per-send edits on top of a definition.
     *
     * Only paths that already hold a string are writable, so an override can
     * reword a field but never introduce structure the template did not have.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, string|null>  $overrides  dot-path => replacement
     * @return array<string, mixed>
     */
    public static function applyOverrides(array $definition, array $overrides): array
    {
        foreach ($overrides as $path => $value) {
            if ($value === null || ! is_string(data_get($definition, $path))) {
                continue;
            }

            data_set($definition, $path, $value);
        }

        return $definition;
    }

    /**
     * Replace every placeholder with its value. Anything left unprovided keeps
     * its placeholder, so an incomplete preview still shows what is missing.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, string>  $values
     * @return array<string, mixed>
     */
    public static function substitute(array $definition, array $values): array
    {
        array_walk_recursive($definition, static function (mixed &$value) use ($values): void {
            if (! is_string($value)) {
                return;
            }

            $value = preg_replace_callback(
                self::PATTERN,
                static fn (array $match): string => (string) ($values[$match[1]] ?? $match[0]),
                $value,
            );
        });

        return $definition;
    }
}
