<?php

namespace App\Api\Schema\Model;

use App\Api\Schema\AbstractAnnotationSchema;
use App\Model\GenericTextStructureAnnotation;

/**
 * Schema for {@see GenericTextStructureAnnotation}: an annotation on a generic text structure.
 */
class GenericTextStructureAnnotationSchema extends AbstractAnnotationSchema
{

    protected function schemaKey(): string
    {
        return 'generic_text_structure_annotation';
    }

    protected function schemaModel(): string
    {
        return GenericTextStructureAnnotation::class;
    }

    protected function hasTimestamps(): bool
    {
        return false;
    }

    protected function configure(): void
    {
        parent::configure();

        // the parent structure (not an id/name lookup, so not auto-discovered)
        $this->relation('genericTextStructure')
            ->required()
            ->labelBy('generic_text_structure_part_number');

        $this->meta([
            'color' => '#dcbeff',
            'isRoot' => false,
        ]);
    }
}
