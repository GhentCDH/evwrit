<?php

namespace App\Tests\Api\Schema;

use App\Api\Schema\SchemaInterface;
use App\Api\Schema\SchemaRegistry;
use App\Api\Service\ModelService;
use App\Model\Text;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The Text service is read-only: findOne only, exposing id/title/text/text_edited.
 */
class TextSchemaTest extends KernelTestCase
{
    private SchemaInterface $schema;
    private ModelService $service;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $this->schema = $container->get(SchemaRegistry::class)->get('text');
        $this->service = $container->get(ModelService::class);
    }

    public function testIsReadOnlyFindOne(): void
    {
        self::assertSame(Text::class, $this->schema->getModelClass());
        self::assertSame([SchemaInterface::OP_FIND_ONE], $this->schema->getAllowedOperations());
        self::assertTrue($this->schema->isListed());
    }

    public function testDescribe(): void
    {
        $out = $this->service->describe($this->schema);

        self::assertSame(['findOne'], array_keys($out['operations']));
        self::assertSame('/api/crouton/model/text/{id}', $out['operations']['findOne']['uri']);
        self::assertSame(['id', 'title', 'text', 'text_edited'], array_keys($out['columns']));
    }
}
