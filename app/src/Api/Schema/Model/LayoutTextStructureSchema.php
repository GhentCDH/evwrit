<?php

namespace App\Api\Schema\Model;

use App\Api\Schema\AbstractAnnotationSchema;
use App\Model\LayoutTextStructure;

/**
 * Schema for {@see LayoutTextStructure}: a layout part (e.g. a line or column) of a text,
 * which layout text structure annotations attach to.
 */
class LayoutTextStructureSchema extends AbstractAnnotationSchema
{

    protected function schemaKey(): string
    {
        return 'layout_text_structure';
    }

    protected function schemaModel(): string
    {
        return LayoutTextStructure::class;
    }

    protected function hasTimestamps(): bool
    {
        return false;
    }

    protected function configure(): void
    {
        parent::configure();

        $this->string('layout_text_structure_part_number', 'Part number')->max(10);
        $this->string('preservation_status')->max(250);
        $this->text('comment');

        $this->meta([
            'color' => '#008080',
            'isRoot' => true,
        ]);
    }
}
