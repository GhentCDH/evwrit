<?php

namespace App\Tests\Api\Schema;

use App\Api\Schema\SchemaRegistry;
use App\Api\Service\ModelService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Text-structure and syntax annotation schemas: lookup relations, parent-structure
 * relation, no created/modified (those tables have no timestamp columns).
 */
class TextStructureSchemaTest extends KernelTestCase
{
    private SchemaRegistry $registry;
    private ModelService $service;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $this->registry = $container->get(SchemaRegistry::class);
        $this->service = $container->get(ModelService::class);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function columns(string $key): array
    {
        return $this->service->describe($this->registry->get($key))['columns'];
    }

    public function testLayoutTextStructureAnnotationColumns(): void
    {
        $columns = $this->columns('layout_text_structure_annotation');

        foreach (['layoutTextStructure', 'type', 'subtype', 'spacing', 'separation', 'orientation',
                     'alignment', 'indentation', 'lectionalSigns', 'lineation', 'pagination'] as $relation) {
            self::assertArrayHasKey($relation, $columns);
        }
        self::assertArrayNotHasKey('created', $columns);
        self::assertArrayNotHasKey('modified', $columns);
        // parent structure is offered as autocomplete on the layout_text_structure service
        self::assertSame(
            '/api/crouton/model/layout_text_structure/schema',
            $columns['layoutTextStructure']['fieldInput']['options']['resource']
        );
    }

    public function testLayoutTextStructureColumns(): void
    {
        $columns = $this->columns('layout_text_structure');

        foreach (['part', 'spacing', 'pagination', 'layout_text_structure_part_number',
                     'preservation_status', 'comment'] as $column) {
            self::assertArrayHasKey($column, $columns);
        }
        self::assertArrayNotHasKey('created', $columns);
    }

    public function testGenericTextStructureColumns(): void
    {
        $columns = $this->columns('generic_text_structure');

        foreach (['part', 'textLevel', 'generic_text_structure_part_number', 'components',
                     'preservation_status', 'comment'] as $column) {
            self::assertArrayHasKey($column, $columns);
        }
        self::assertArrayNotHasKey('created', $columns);

        $annotation = $this->columns('generic_text_structure_annotation');
        foreach (['genericTextStructure', 'type', 'subtype', 'standardForm', 'attachedTo',
                     'attachmentType', 'speechAct', 'informationStatus'] as $relation) {
            self::assertArrayHasKey($relation, $annotation);
        }
        self::assertArrayNotHasKey('created', $annotation);
    }

    public function testSyntaxAnnotation(): void
    {
        $schema = $this->registry->get('morpho_syntactical_annotation');

        self::assertSame('Syntax annotation', $schema->getName());
        $columns = $this->columns('morpho_syntactical_annotation');
        self::assertArrayHasKey('modalityForm', $columns);
        self::assertArrayHasKey('created', $columns);
    }
}
