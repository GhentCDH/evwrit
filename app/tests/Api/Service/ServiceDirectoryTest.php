<?php

namespace App\Tests\Api\Service;

use App\Api\Schema\SchemaRegistry;
use App\Api\Service\ModelService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\RouterInterface;

/**
 * GET /api/crouton/services directory: annotation services listed, lookups hidden by default;
 * GET /api/crouton/services/annotations: annotation services only.
 */
class ServiceDirectoryTest extends KernelTestCase
{
    private ModelService $service;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->service = self::getContainer()->get(ModelService::class);
    }

    public function testListsAnnotationServicesAndExcludesLookups(): void
    {
        $ids = array_column($this->service->listServices(), 'id');

        self::assertContains('lexis_annotation', $ids);
        self::assertContains('handshift_annotation', $ids);
        self::assertNotContains('annotation_type_lexis', $ids); // lookup hidden by default
    }

    public function testEntryShape(): void
    {
        $entry = null;
        foreach ($this->service->listServices() as $row) {
            if ($row['id'] === 'lexis_annotation') {
                $entry = $row;
            }
        }

        self::assertNotNull($entry);
        self::assertSame(['id', 'label', 'uri'], array_keys($entry));
        self::assertNotEmpty($entry['label']);
        self::assertSame('/api/crouton/model/lexis_annotation/schema', $entry['uri']);
    }

    public function testAllIncludesLookups(): void
    {
        $ids = array_column($this->service->listServices(true), 'id');

        self::assertContains('annotation_type_lexis', $ids);
    }

    public function testListedFlags(): void
    {
        $registry = self::getContainer()->get(SchemaRegistry::class);

        self::assertTrue($registry->get('lexis_annotation')->isListed());          // annotation -> listed
        self::assertFalse($registry->get('annotation_type_lexis')->isListed()); // lookup -> hidden
    }

    public function testAnnotationServicesListsEveryAnnotationSchema(): void
    {
        $ids = array_column($this->service->listAnnotationServices(), 'id');

        self::assertEqualsCanonicalizing([
            'handshift_annotation',
            'language_annotation',
            'lexis_annotation',
            'morphology_annotation',
            'orthography_annotation',
            'typography_annotation',
            'morpho_syntactical_annotation',
            'layout_text_structure',
            'layout_text_structure_annotation',
            'generic_text_structure',
            'generic_text_structure_annotation',
        ], $ids);
    }

    public function testAnnotationServicesExcludeTextAndLookups(): void
    {
        $ids = array_column($this->service->listAnnotationServices(), 'id');

        self::assertNotContains('text', $ids);
        self::assertNotContains('annotation_type_lexis', $ids);
    }

    public function testTextIsListed(): void
    {
        self::assertContains('text', array_column($this->service->listServices(), 'id'));
    }

    public function testRoutesLiveUnderCrouton(): void
    {
        /** @var RouterInterface $router */
        $router = self::getContainer()->get(RouterInterface::class);

        self::assertSame('api_crouton_services', $router->match('/api/crouton/services')['_route']);
        self::assertSame(
            'api_crouton_services_annotations',
            $router->match('/api/crouton/services/annotations')['_route']
        );
        self::assertSame('api_model_find', $router->match('/api/crouton/model/lexis_annotation')['_route']);
        self::assertSame('api_model_schema', $router->match('/api/crouton/model/lexis_annotation/schema')['_route']);
    }

    /**
     * @dataProvider oldPaths
     */
    public function testOldModelPathsAreGone(string $path): void
    {
        /** @var RouterInterface $router */
        $router = self::getContainer()->get(RouterInterface::class);

        $this->expectException(ResourceNotFoundException::class);
        $router->match($path);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function oldPaths(): iterable
    {
        yield ['/api/model'];
        yield ['/api/model/lexis_annotation'];
        yield ['/api/model/lexis_annotation/schema'];
    }
}
