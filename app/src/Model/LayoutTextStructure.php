<?php

namespace App\Model;


use App\Model\Lookup\LayoutTextStructurePart;
use App\Model\Lookup\TextStructureAlignment;
use App\Model\Lookup\TextStructureIndentation;
use App\Model\Lookup\TextStructureLectionalSigns;
use App\Model\Lookup\TextStructureLineation;
use App\Model\Lookup\TextStructureOrientation;
use App\Model\Lookup\TextStructurePagination;
use App\Model\Lookup\TextStructureSeparation;
use App\Model\Lookup\TextStructureSpacing;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use ReflectionException;

/**
 * Class LayoutTextStructure
 *
 * @property int $layout_text_structure_id
 * @property int $text_selection_id
 * @property int $layout_text_structure_part_id
 * @property string $layout_text_structure_part_number
 * @property string $preservation_status
 * @property string $comment
 *
 * @property TextSelection textSelection
 * @property LayoutTextStructurePart part
 * @property string partNumber*
 * @property AnnotationOverride override
 * @package App\Model
 */
class LayoutTextStructure extends AbstractModel
{
    protected $with = ['textSelection',
//        'textSelection.sourceText',
        'part'];

    /**
     * @return BelongsTo|TextSelection
     * @throws ReflectionException
     */
    public function textSelection(): belongsTo
    {
        return $this->belongsTo(TextSelection::class);
    }

    /**
     * @return BelongsTo|LayoutTextStructurePart
     * @throws ReflectionException
     */
    public function part(): belongsTo
    {
        return $this->belongsTo(LayoutTextStructurePart::class);
    }

    /**
     * @return string
     */
    public function getPartNumberAttribute(): ?string
    {
        return $this->layout_text_structure_part_number;
    }

    /**
     * @return BelongsTo|TextStructureSpacing
     * @throws ReflectionException
     */
    public function spacing(): belongsTo
    {
        return $this->belongsTo(TextStructureSpacing::class);
    }

    /**
     * @return BelongsTo|TextStructureSeparation
     * @throws ReflectionException
     */
    public function separation(): belongsTo
    {
        return $this->belongsTo(TextStructureSeparation::class);
    }

    /**
     * @return BelongsTo|TextStructureOrientation
     * @throws ReflectionException
     */
    public function orientation(): belongsTo
    {
        return $this->belongsTo(TextStructureOrientation::class);
    }

    /**
     * @return BelongsTo|TextStructureAlignment
     * @throws ReflectionException
     */
    public function alignment(): belongsTo
    {
        return $this->belongsTo(TextStructureAlignment::class);
    }

    /**
     * @return BelongsTo|TextStructureIndentation
     * @throws ReflectionException
     */
    public function indentation(): belongsTo
    {
        return $this->belongsTo(TextStructureIndentation::class);
    }

    /**
     * @return BelongsTo|TextStructureLectionalSigns
     * @throws ReflectionException
     */
    public function lectionalSigns(): belongsTo
    {
        return $this->belongsTo(TextStructureLectionalSigns::class);
    }

    /**
     * @return BelongsTo|TextStructureLineation
     * @throws ReflectionException
     */
    public function lineation(): belongsTo
    {
        return $this->belongsTo(TextStructureLineation::class);
    }

    /**
     * @return BelongsTo|TextStructurePagination
     * @throws ReflectionException
     */
    public function pagination(): belongsTo
    {
        return $this->belongsTo(TextStructurePagination::class);
    }

    /**
     * @return Text|BelongsTo
     * @throws ReflectionException
     */
    public function sourceText(): Text
    {
        return $this->textSelection->sourceText;
    }

    public function override(): MorphOne
    {
        return $this->morphOne(AnnotationOverride::class, 'annotation');
    }

}
