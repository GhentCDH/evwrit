<?php

namespace App\Api\Schema\Model;

use App\Api\Schema\AbstractLookupSchema;
use App\Model\Attestation;

class AttestationSchema extends AbstractSchema
{
    protected function serviceKey(): string
    {
        return 'attestation';
    }

    protected function serviceModel(): string
    {
        return Attestation::class;
    }
}
