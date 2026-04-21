<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>

<OAI-PMH xmlns="http://www.openarchives.org/OAI/2.0/"
         xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/ http://www.openarchives.org/OAI/2.0/OAI-PMH.xsd">
    <responseDate>{{ $responseDate }}</responseDate>
    <request{!! $requestAttributes !!}>{{ $baseUrl }}</request>
    <ListRecords>
@foreach ($records as $record)
        <record>
            <header{{ $record->deleted ? ' status="deleted"' : '' }}>
                <identifier>{{ $record->identifier->toString() }}</identifier>
                <datestamp>{{ $record->datestampIso8601() }}</datestamp>
@foreach ($record->sets as $set)
                <setSpec>{{ $set }}</setSpec>
@endforeach
            </header>
@if (! $record->deleted)
            <metadata>
                {!! $record->metadataXml !!}
            </metadata>
@endif
        </record>
@endforeach
@if ($emitToken)
        <resumptionToken completeListSize="{{ $completeListSize }}" cursor="{{ $cursor }}">{{ $token }}</resumptionToken>
@endif
    </ListRecords>
</OAI-PMH>
