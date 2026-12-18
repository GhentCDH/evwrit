<?php

namespace App\Api\Schema\Model;

use App\Api\Schema\AbstractAnnotationSchema;
use App\Model\LayoutTextStructureAnnotation;

/**
 * Schema for {@see LayoutTextStructureAnnotation}: an annotation on a layout text structure.
 */
class LayoutTextStructureAnnotationSchema extends AbstractAnnotationSchema
{

    protected function schemaKey(): string
    {
        return 'layout_text_structure_annotation';
    }

    protected function schemaModel(): string
    {
        return LayoutTextStructureAnnotation::class;
    }

    protected function hasTimestamps(): bool
    {
        return false;
    }

    protected function configure(): void
    {
        parent::configure();

        // the parent structure (not an id/name lookup, so not auto-discovered)
        $this->relation('layoutTextStructure')
            ->required()
            ->labelBy('layout_text_structure_part_number');

        $this->meta([
            'color' => '#469990',
            'isRoot' => false,
        ]);
    }
}
