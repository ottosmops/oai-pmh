<?php

namespace Ottosmops\OaiPmh\Enums;

/**
 * OAI-PMH 2.0 error codes (§3.6).
 *
 * The case name is the wire-level code emitted in `<error code="…">`;
 * the case value is a human-readable default message per the spec.
 */
enum Errors: string
{
    case badArgument = 'The request includes illegal arguments, is missing required arguments, includes a repeated argument, or values for arguments have an illegal syntax.';
    case badResumptionToken = 'The value of the resumptionToken argument is invalid or expired.';
    case badVerb = 'Value of the verb argument is not a legal OAI-PMH verb, the verb argument is missing, or the verb argument is repeated.';
    case cannotDisseminateFormat = 'The metadata format identified by the value given for the metadataPrefix argument is not supported by the item or by the repository.';
    case idDoesNotExist = 'The value of the identifier argument is unknown or illegal in this repository.';
    case noMetadataFormats = 'There are no metadata formats available for the specified item.';
    case noRecordsMatch = 'The combination of the values of the from, until, set and metadataPrefix arguments results in an empty list.';
    case noSetHierarchy = 'The repository does not support sets.';
}
