<?php

namespace Ottosmops\OaiPmh\Http\Controllers\Verbs;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Ottosmops\OaiPmh\Enums\Errors;
use Ottosmops\OaiPmh\Exceptions\OaiException;
use Ottosmops\OaiPmh\Http\RequestContext;

/**
 * Base class for OAI-PMH verb handlers. Each subclass implements
 * handle(): Responsable and uses the $request + $args it's given.
 *
 * Verbs are stateless; controller instantiates a fresh handler per
 * request.
 */
abstract class Verb
{
    public function __construct(
        protected readonly Request $request,
        /** @var array<string, mixed> */
        protected readonly array $args,
    ) {}

    abstract public function handle(): Responsable;

    protected function requestAttributes(): string
    {
        return RequestContext::toAttributes($this->args);
    }

    protected function baseUrl(): string
    {
        return RequestContext::baseUrl($this->request);
    }

    protected function assertRequired(string $arg): void
    {
        if (! isset($this->args[$arg]) || $this->args[$arg] === '') {
            throw OaiException::of(Errors::badArgument, "Required argument '{$arg}' is missing");
        }
    }
}
