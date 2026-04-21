<?php

namespace Ottosmops\OaiPmh\Exceptions;

use Ottosmops\OaiPmh\Enums\Errors;
use RuntimeException;

/**
 * Thrown by verb handlers to signal an OAI-PMH error. The controller
 * catches it and renders `error.blade.php` with the attached error
 * list.
 *
 * Carries a list of (code, message) pairs so a single response can
 * report multiple errors (the spec allows emitting more than one
 * `<error>` element, e.g. badArgument for several missing params).
 */
class OaiException extends RuntimeException
{
    /** @var array<int, array{0: string, 1: string}> */
    public array $errors;

    /**
     * @param  array<int, array{0: string, 1: string}>  $errors
     */
    public function __construct(array $errors, ?string $message = null)
    {
        $this->errors = $errors;
        parent::__construct($message ?? 'OAI-PMH error: '.($errors[0][0] ?? 'unknown'));
    }

    public static function of(Errors $code, ?string $message = null): self
    {
        return new self([[$code->name, $message ?? $code->value]]);
    }
}
