<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>

<OAI-PMH xmlns="http://www.openarchives.org/OAI/2.0/"
         xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/ http://www.openarchives.org/OAI/2.0/OAI-PMH.xsd">
    <responseDate>{{ $responseDate }}</responseDate>
    <request{!! $requestAttributes !!}>{{ $baseUrl }}</request>
    <Identify>
        <repositoryName>{{ $repositoryName }}</repositoryName>
        <baseURL>{{ $baseUrl }}</baseURL>
        <protocolVersion>2.0</protocolVersion>
@foreach ($adminEmails as $email)
        <adminEmail>{{ $email }}</adminEmail>
@endforeach
        <earliestDatestamp>{{ $earliestDatestamp }}</earliestDatestamp>
        <deletedRecord>{{ $deletedRecord }}</deletedRecord>
        <granularity>{{ $granularity }}</granularity>
@if ($sampleIdentifier)
        <description>
            <oai-identifier xmlns="http://www.openarchives.org/OAI/2.0/oai-identifier"
                            xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                            xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/oai-identifier http://www.openarchives.org/OAI/2.0/oai-identifier.xsd">
                <scheme>oai</scheme>
                <repositoryIdentifier>{{ parse_url($baseUrl, PHP_URL_HOST) ?: 'example.org' }}</repositoryIdentifier>
                <delimiter>:</delimiter>
                <sampleIdentifier>{{ $sampleIdentifier }}</sampleIdentifier>
            </oai-identifier>
        </description>
@endif
@if (! empty($friends))
        <description>
            <friends xmlns="http://www.openarchives.org/OAI/2.0/friends/"
                     xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                     xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/friends/ http://www.openarchives.org/OAI/2.0/friends.xsd">
@foreach ($friends as $name => $url)
                <baseURL>{{ $url }}</baseURL>
@endforeach
            </friends>
        </description>
@endif
    </Identify>
</OAI-PMH>
