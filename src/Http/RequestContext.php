<?php

namespace Ottosmops\OaiPmh\Http;

use Illuminate\Http\Request;

/**
 * Helpers for turning an incoming OAI-PMH request into the data the
 * views need for the `<request>` element (§3.2). Kept separate from
 * the controller so it's unit-testable and reusable from any verb.
 */
final class RequestContext
{
    /**
     * Render the original request arguments as inline XML attributes
     * for the `<request>` element. Returns an empty string (no
     * attributes) for badVerb / badArgument errors per §3.2.
     *
     * @param  array<string, mixed>  $args
     */
    public static function toAttributes(array $args): string
    {
        if (empty($args)) {
            return '';
        }

        $out = '';
        foreach ($args as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            // Keys starting with _ are internal (e.g. _tokenState) and must
            // not leak into the wire-level `<request>` element.
            if (is_string($key) && str_starts_with($key, '_')) {
                continue;
            }
            if (! is_scalar($value) && ! $value instanceof \Stringable) {
                continue;
            }
            $encodedValue = htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $encodedKey = htmlspecialchars((string) $key, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $out .= " {$encodedKey}=\"{$encodedValue}\"";
        }

        return $out;
    }

    /**
     * Base URL used in the `<request>` element — the consumer-registered
     * route URL, never the full URL-with-query-string.
     */
    public static function baseUrl(Request $request): string
    {
        return $request->url();
    }
}
