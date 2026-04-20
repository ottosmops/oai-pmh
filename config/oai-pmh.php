<?php

/**
 * Defaults for the OAI-PMH 2.0 protocol server.
 * Publish via: php artisan vendor:publish --tag=oai-pmh-config
 */
return [
    /*
    |--------------------------------------------------------------------------
    | Repository identity (OAI-PMH §4.2 Identify)
    |--------------------------------------------------------------------------
    */
    'repository_name' => null,
    'admin_email' => null,
    'sample_identifier' => null, // string or Closure returning a string

    /*
    |--------------------------------------------------------------------------
    | Protocol parameters
    |--------------------------------------------------------------------------
    */
    'granularity' => 'YYYY-MM-DDThh:mm:ssZ',
    'deletedRecord' => 'no', // no | persistent | transient (§2.5.1)

    /*
    |--------------------------------------------------------------------------
    | Pagination limits
    |--------------------------------------------------------------------------
    | Records tend to be large XML payloads (limit small); identifier-only
    | responses are compact (limit larger). Both paginate via resumption
    | tokens per §3.5.
    */
    'limit' => 50,
    'limit_identifier' => 200,

    /*
    |--------------------------------------------------------------------------
    | Metadata formats (§3.4)
    |--------------------------------------------------------------------------
    | Each entry keyed by metadataPrefix. Register an OaiRepositoryContract
    | implementation to serve that format. The `oai_dc` prefix is mandatory
    | for a conforming repository (§2.5); consumers typically register it.
    */
    'metadataFormats' => [
        // 'oai_dc' => [
        //     'repository' => \App\Services\Oai\OaiDcRepository::class,
        //     'schema' => 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd',
        //     'namespace' => 'http://www.openarchives.org/OAI/2.0/oai_dc/',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Sets (§2.6) — optional; leave empty to trigger noSetHierarchy on ListSets
    |--------------------------------------------------------------------------
    */
    'sets' => [
        // ['spec' => 'foo', 'name' => 'Foo', 'description' => '…'],
        // ['spec' => 'foo:bar', 'name' => 'Bar', 'description' => '…'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Friends — optional OAI-PMH friend repositories (§2.2 description)
    |--------------------------------------------------------------------------
    */
    'friends' => [
        // 'Some Friendly Archive' => 'https://friend.example/oai',
    ],
];
