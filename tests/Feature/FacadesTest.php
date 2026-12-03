<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Tests\Feature;

use Harvardartmuseums\HamAPI\DTOs\ApiResponse;
use Harvardartmuseums\HamAPI\DTOs\ArtObject;
use Harvardartmuseums\HamAPI\DTOs\Exhibition;
use Harvardartmuseums\HamAPI\DTOs\Person;
use Harvardartmuseums\HamAPI\DTOs\Publication;
use Harvardartmuseums\HamAPI\Facades\Exhibitions;
use Harvardartmuseums\HamAPI\Facades\Objects;
use Harvardartmuseums\HamAPI\Facades\People;
use Harvardartmuseums\HamAPI\Facades\Publications;
use Harvardartmuseums\HamAPI\Services\Builders\ExhibitionQueryBuilder;
use Harvardartmuseums\HamAPI\Services\Builders\ObjectQueryBuilder;
use Harvardartmuseums\HamAPI\Services\Builders\PersonQueryBuilder;
use Harvardartmuseums\HamAPI\Services\Builders\PublicationQueryBuilder;
use Harvardartmuseums\HamAPI\Tests\TestCase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

class FacadesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            '*' => Http::response(['info' => ['totalrecords' => 10], 'records' => []]),
        ]);
    }

    public function test_objects_facade_returns_query_builder(): void
    {
        $builder = Objects::query();

        $this->assertInstanceOf(ObjectQueryBuilder::class, $builder);
    }

    public function test_objects_facade_can_chain_methods(): void
    {
        $builder = Objects::classification('Paintings')
            ->century('19th century')
            ->hasImage()
            ->limit(20);

        $this->assertInstanceOf(ObjectQueryBuilder::class, $builder);

        $results = $builder->get();
        $this->assertInstanceOf(ApiResponse::class, $results);
    }

    public function test_objects_facade_static_methods_work(): void
    {
        $results = Objects::onView()->limit(10)->get();

        $this->assertInstanceOf(ApiResponse::class, $results);
        $this->assertArrayHasKey('info', $results);
    }

    public function test_people_facade_returns_query_builder(): void
    {
        $builder = People::query();

        $this->assertInstanceOf(PersonQueryBuilder::class, $builder);
    }

    public function test_people_facade_can_chain_methods(): void
    {
        $builder = People::role('Artist')
            ->culture('French')
            ->minObjectCount(10)
            ->limit(20);

        $this->assertInstanceOf(PersonQueryBuilder::class, $builder);

        $results = $builder->get();
        $this->assertInstanceOf(ApiResponse::class, $results);
    }

    public function test_exhibitions_facade_returns_query_builder(): void
    {
        $builder = Exhibitions::query();

        $this->assertInstanceOf(ExhibitionQueryBuilder::class, $builder);
    }

    public function test_exhibitions_facade_can_filter_by_status(): void
    {
        $currentExhibitions = Exhibitions::current()->get();
        $pastExhibitions = Exhibitions::past()->get();
        $upcomingExhibitions = Exhibitions::upcoming()->get();

        $this->assertInstanceOf(ApiResponse::class, $currentExhibitions);
        $this->assertInstanceOf(ApiResponse::class, $pastExhibitions);
        $this->assertInstanceOf(ApiResponse::class, $upcomingExhibitions);
    }

    public function test_publications_facade_returns_query_builder(): void
    {
        $builder = Publications::query();

        $this->assertInstanceOf(PublicationQueryBuilder::class, $builder);
    }

    public function test_publications_facade_can_chain_methods(): void
    {
        $builder = Publications::yearRange(2010, 2020)
            ->publicationType('Book')
            ->temporalOrder()
            ->limit(50);

        $this->assertInstanceOf(PublicationQueryBuilder::class, $builder);

        $results = $builder->get();
        $this->assertInstanceOf(ApiResponse::class, $results);
    }

    public function test_facade_aliases_are_registered(): void
    {
        // Test that the aliases work by using them directly
        $objectsBuilder = \HamObjects::query();
        $peopleBuilder = \HamPeople::query();
        $exhibitionsBuilder = \HamExhibitions::query();
        $publicationsBuilder = \HamPublications::query();

        $this->assertInstanceOf(ObjectQueryBuilder::class, $objectsBuilder);
        $this->assertInstanceOf(PersonQueryBuilder::class, $peopleBuilder);
        $this->assertInstanceOf(ExhibitionQueryBuilder::class, $exhibitionsBuilder);
        $this->assertInstanceOf(PublicationQueryBuilder::class, $publicationsBuilder);
    }

    public function test_facades_can_find_by_id(): void
    {
        // Replace the catch-all fake from setUp() so each endpoint answers itself.
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([
            '*/object/123*' => Http::response(['id' => 123, 'title' => 'Test Object']),
            '*/person/456*' => Http::response(['id' => 456, 'displayname' => 'Test Person']),
            '*/exhibition/789*' => Http::response(['id' => 789, 'title' => 'Test Exhibition']),
            '*/publication/999*' => Http::response(['id' => 999, 'title' => 'Test Publication']),
        ]);

        $object = Objects::find(123);
        $person = People::find(456);
        $exhibition = Exhibitions::find(789);
        $publication = Publications::find(999);

        $this->assertInstanceOf(ArtObject::class, $object);
        $this->assertInstanceOf(Person::class, $person);
        $this->assertInstanceOf(Exhibition::class, $exhibition);
        $this->assertInstanceOf(Publication::class, $publication);

        $this->assertSame(123, $object->id);
        $this->assertSame('Test Object', $object['title']);
        $this->assertSame('Test Person', $person->getDisplayName());
        $this->assertSame(789, $exhibition->getId());
        $this->assertSame('Test Publication', $publication->getDisplayTitle());
    }
}
