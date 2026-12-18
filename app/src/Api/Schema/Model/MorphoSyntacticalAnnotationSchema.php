<?php

namespace App\Api\Schema\Model;

use App\Api\Schema\AbstractAnnotationSchema;
use App\Model\MorphoSyntacticalAnnotation;

/**
 * Schema for {@see MorphoSyntacticalAnnotation}, presented as "Syntax" annotations.
 */
class MorphoSyntacticalAnnotationSchema extends AbstractAnnotationSchema
{

    protected function schemaKey(): string
    {
        return 'morpho_syntactical_annotation';
    }

    protected function schemaName(): string
    {
        return 'Syntax annotation';
    }

    protected function schemaModel(): string
    {
        return MorphoSyntacticalAnnotation::class;
    }

    protected function configure(): void
    {
        parent::configure();

        $this->meta([
            'color' => '#3cb44b',
            'isRoot' => true,
        ]);
    }
}
