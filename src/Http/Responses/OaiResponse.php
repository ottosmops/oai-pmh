<?php

namespace Ottosmops\OaiPmh\Http\Responses;

use Carbon\Carbon;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Response;

/**
 * Consistent wrapper for every verb / error response. Ensures the
 * Content-Type is `text/xml; charset=utf-8` per OAI-PMH §3.1.2.1
 * and exposes a stable `responseDate` (injected by controller for
 * testability).
 */
final class OaiResponse implements Responsable
{
    /**
     * @param  array<string, mixed>  $viewData
     */
    public function __construct(
        private readonly string $view,
        private readonly array $viewData,
    ) {}

    public function toResponse($request): Response
    {
        $xml = view($this->view, $this->viewData)->render();

        // Strip any leading whitespace that Blade can leave before the
        // `<?xml` declaration — the XSD validator rejects that.
        $xml = ltrim($xml);

        return new Response($xml, 200, [
            'Content-Type' => 'text/xml; charset=utf-8',
        ]);
    }

    public static function now(): string
    {
        return Carbon::now('UTC')->toIso8601ZuluString();
    }
}
