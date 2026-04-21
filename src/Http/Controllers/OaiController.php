<?php

namespace Ottosmops\OaiPmh\Http\Controllers;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Ottosmops\OaiPmh\Enums\Errors;
use Ottosmops\OaiPmh\Enums\Verbs;
use Ottosmops\OaiPmh\Exceptions\OaiException;
use Ottosmops\OaiPmh\Http\Controllers\Verbs\GetRecord;
use Ottosmops\OaiPmh\Http\Controllers\Verbs\Identify;
use Ottosmops\OaiPmh\Http\Controllers\Verbs\ListIdentifiers;
use Ottosmops\OaiPmh\Http\Controllers\Verbs\ListMetadataFormats;
use Ottosmops\OaiPmh\Http\Controllers\Verbs\ListRecords;
use Ottosmops\OaiPmh\Http\Controllers\Verbs\ListSets;
use Ottosmops\OaiPmh\Http\Controllers\Verbs\Verb;
use Ottosmops\OaiPmh\Http\RequestContext;
use Ottosmops\OaiPmh\Http\Responses\OaiResponse;
use Ottosmops\OaiPmh\Services\ResumptionTokenCodec;
use Symfony\Component\HttpFoundation\Response;

/**
 * Entry point for OAI-PMH requests. Accepts GET + POST, dispatches
 * to the right verb handler, and converts any OaiException into
 * an error response per OAI-PMH 2.0 §3.6.
 */
class OaiController
{
    private const VERB_MAP = [
        'GetRecord' => GetRecord::class,
        'Identify' => Identify::class,
        'ListIdentifiers' => ListIdentifiers::class,
        'ListMetadataFormats' => ListMetadataFormats::class,
        'ListRecords' => ListRecords::class,
        'ListSets' => ListSets::class,
    ];

    public function __construct(private readonly ResumptionTokenCodec $tokenCodec) {}

    public function __invoke(Request $request): Response
    {
        // Merge POST + GET args; GET wins on conflict (matches Laravel's default).
        $args = $request->all();

        $verbName = $args['verb'] ?? null;
        if (! is_string($verbName) || Verbs::tryFrom($verbName) === null) {
            // badVerb: per §3.2, emit request with NO argument attributes.
            return $this->errorResponse($request, [], [
                [Errors::badVerb->name, Errors::badVerb->value],
            ]);
        }

        // Remaining request arguments (those visible in the `<request>` element).
        $echoArgs = $args;

        try {
            // If a resumptionToken is present, decode it and hydrate the
            // remaining arguments from the token payload — repositories
            // never see tokens. Token + exclusive args is a protocol error.
            if (! empty($args['resumptionToken']) && is_string($args['resumptionToken'])) {
                $exclusives = ['metadataPrefix', 'from', 'until', 'set', 'identifier'];
                foreach ($exclusives as $exclusive) {
                    if (! empty($args[$exclusive])) {
                        throw OaiException::of(
                            Errors::badArgument,
                            "Argument '{$exclusive}' may not be combined with 'resumptionToken'"
                        );
                    }
                }

                $state = $this->tokenCodec->tryDecode($args['resumptionToken']);
                if ($state === null) {
                    throw OaiException::of(Errors::badResumptionToken);
                }

                // Hydrate args from the token payload for the verb handler.
                $args = array_merge($args, [
                    'metadataPrefix' => $state->metadataPrefix,
                    'from' => $state->from,
                    'until' => $state->until,
                    'set' => $state->set,
                    '_tokenState' => $state,
                ]);
            }

            /** @var class-string<Verb> $handlerClass */
            $handlerClass = self::VERB_MAP[$verbName];
            /** @var Verb $handler */
            $handler = app()->make($handlerClass, ['request' => $request, 'args' => $args]);

            $response = $handler->handle();

            return $response instanceof Responsable
                ? $response->toResponse($request)
                : $response;
        } catch (OaiException $e) {
            return $this->errorResponse($request, $echoArgs, $e->errors);
        }
    }

    /**
     * @param  array<string, mixed>  $echoArgs
     * @param  array<int, array{0: string, 1: string}>  $errors
     */
    private function errorResponse(Request $request, array $echoArgs, array $errors): Response
    {
        // Per §3.2, for badVerb / badArgument the <request> element carries
        // NO argument attributes. We detect those cases from the error list.
        $codes = array_column($errors, 0);
        $stripAttrs = array_intersect(['badVerb', 'badArgument'], $codes) !== [];

        $attributes = $stripAttrs ? '' : RequestContext::toAttributes($echoArgs);

        $response = new OaiResponse('oai-pmh::error', [
            'responseDate' => OaiResponse::now(),
            'requestAttributes' => $attributes,
            'requestUrl' => $request->url(),
            'errors' => $errors,
        ]);

        return $response->toResponse($request);
    }
}
