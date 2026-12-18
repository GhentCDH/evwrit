<?php

namespace App\Api\Schema\Model;

use App\Api\Schema\AbstractAnnotationSchema;
use App\Model\GenericTextStructure;

/**
 * Schema for {@see GenericTextStructure}: a generic (content) part of a text, which generic
 * text structure annotations attach to.
 */
class GenericTextStructureSchema extends AbstractAnnotationSchema
{

    protected function schemaKey(): string
    {
        return 'generic_text_structure';
    }

    protected function schemaModel(): string
    {
        return GenericTextStructure::class;
    }

    protected function hasTimestamps(): bool
    {
        return false;
    }

    protected function configure(): void
    {
        parent::configure();

        $this->string('generic_text_structure_part_number', 'Part number')->max(10);
        // text level (per-text Level row, not an id/name lookup, so not auto-discovered)
        $this->relation('textLevel', 'Level')->labelBy('number');
        $this->string('components')->max(250);
        $this->string('preservation_status')->max(250);
        $this->text('comment');

        $this->meta([
            'color' => '#911eb4',
            'isRoot' => true,
        ]);
    }
}
