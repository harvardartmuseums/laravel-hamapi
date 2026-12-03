<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Tests\Unit\DTOs;

use Harvardartmuseums\HamAPI\DTOs\ApiResponse;
use Harvardartmuseums\HamAPI\DTOs\ArtObject;
use Harvardartmuseums\HamAPI\DTOs\Exhibition;
use Harvardartmuseums\HamAPI\DTOs\Image;
use Harvardartmuseums\HamAPI\DTOs\Person;
use Harvardartmuseums\HamAPI\DTOs\Publication;
use Harvardartmuseums\HamAPI\DTOs\Record;
use Harvardartmuseums\HamAPI\Tests\TestCase;
use Illuminate\Support\Carbon;
use LogicException;

class RecordTest extends TestCase
{
    public function test_record_reads_fields_as_properties_arrays_and_dot_paths(): void
    {
        $record = Record::fromArray(['id' => 7, 'title' => 'Dog', 'people' => [['name' => 'A']], '_score' => '0.5']);

        $this->assertSame(7, $record->getId());
        $this->assertSame('Dog', $record->title);
        $this->assertSame('Dog', $record['title']);
        $this->assertSame('A', $record->get('people.0.name'));
        $this->assertNull($record->missing);
        $this->assertTrue(isset($record['title']));
        $this->assertFalse(isset($record->missing));
        $this->assertSame(0.5, $record->getScore());
        $this->assertSame('{"id":7,"title":"Dog","people":[{"name":"A"}],"_score":"0.5"}', json_encode($record));
    }

    public function test_records_survive_partial_and_odd_typed_responses(): void
    {
        // Gallery ids are strings; person ids ints; fields= may drop anything.
        $this->assertSame('1000', Record::fromArray(['id' => '1000'])->getId());
        $this->assertSame('Untitled', ArtObject::fromArray(['id' => 1])->getDisplayTitle());
        $this->assertSame('Unknown', Person::fromArray([])->getDisplayName());
    }

    public function test_records_are_read_only(): void
    {
        $this->expectException(LogicException::class);

        $record = Record::fromArray(['id' => 1]);
        $record['id'] = 2;
    }

    public function test_last_update_is_parsed(): void
    {
        $record = Record::fromArray(['lastupdate' => '2026-11-28T16:05:58-05:00']);

        $this->assertSame('2026-11-28T21:05:58+00:00', $record->getLastUpdate()?->utc()->toIso8601String());
    }

    public function test_art_object_helpers(): void
    {
        $object = ArtObject::fromArray([
            'people' => [
                ['role' => 'Publisher', 'name' => 'P'],
                ['role' => 'Artist', 'name' => 'Vincent van Gogh', 'displayname' => 'Vincent van Gogh'],
            ],
            'primaryimageurl' => 'https://nrs.harvard.edu/x',
            'gallery' => ['gallerynumber' => '2200'],
        ]);

        $this->assertSame('Vincent van Gogh', $object->getPrimaryArtist());
        $this->assertCount(1, $object->getArtists());
        $this->assertTrue($object->hasImage());
        $this->assertTrue($object->isOnView());
    }

    public function test_person_roles_are_read_from_role_objects(): void
    {
        $person = Person::fromArray([
            'roles' => [['role' => 'Artist', 'context' => 'object'], ['role' => 'Author']],
            'datebegin' => 1840,
            'dateend' => 1926,
        ]);

        $this->assertSame(['Artist', 'Author'], $person->getRoles());
        $this->assertTrue($person->isArtist());
        $this->assertFalse($person->hasRole('Donor'));
        $this->assertSame('1840-1926', $person->getLifeDates());
        $this->assertNull(Person::fromArray(['datebegin' => 0, 'dateend' => 0])->getLifeDates());
    }

    public function test_exhibition_status_comes_from_dates(): void
    {
        $exhibition = Exhibition::fromArray([
            'begindate' => '2011-09-06',
            'enddate' => '2012-04-08',
            'venues' => [['name' => 'Arthur M. Sackler Museum', 'ishamvenue' => 1]],
        ]);
        $during = Carbon::parse('2012-01-01');

        $this->assertTrue($exhibition->isCurrent($during));
        $this->assertFalse($exhibition->isPast($during));
        $this->assertTrue($exhibition->isPast(Carbon::parse('2013-01-01')));
        $this->assertTrue($exhibition->isUpcoming(Carbon::parse('2011-01-01')));
        $this->assertSame('September 6, 2011 – April 8, 2012', $exhibition->getDateRange());
        $this->assertSame('Arthur M. Sackler Museum', $exhibition->getPrimaryVenue());
        $this->assertTrue($exhibition->isAtHam());
    }

    public function test_publication_helpers(): void
    {
        $publication = Publication::fromArray([
            'title' => 'Le vite',
            'format' => 'Book',
            'publicationplace' => 'Rome',
            'publicationyear' => 1672,
            'people' => [
                ['role' => 'Publisher', 'name' => 'Mascardi'],
                ['role' => 'Author', 'name' => 'Giovanni Pietro Bellori'],
                ['role' => 'Editor', 'name' => 'B'],
                ['role' => 'Author', 'name' => 'C'],
            ],
        ]);

        $this->assertTrue($publication->isBook());
        $this->assertSame('Giovanni Pietro Bellori', $publication->getPrimaryAuthor());
        $this->assertSame('Giovanni Pietro Bellori, B, and C', $publication->getAuthorsString());
        $this->assertSame('Mascardi', $publication->getPublisher());
        $this->assertSame(
            'Giovanni Pietro Bellori, B, and C. <em>Le vite</em>. Rome: Mascardi. 1672.',
            $publication->getFormattedCitation()
        );
    }

    public function test_image_urls(): void
    {
        $image = Image::fromArray([
            'baseimageurl' => 'https://nrs.harvard.edu/urn-3:HUAM:1',
            'iiifbaseuri' => 'https://ids.lib.harvard.edu/ids/iiif/1/',
            'descriptions' => [['text' => 'A dog']],
        ]);

        $this->assertSame('https://nrs.harvard.edu/urn-3:HUAM:1?width=400', $image->getUrl(400));
        $this->assertSame('https://ids.lib.harvard.edu/ids/iiif/1/full/!200,200/0/default.jpg', $image->getIiifUrl('!200,200'));
        $this->assertSame('A dog', $image->getDescription());
    }

    public function test_without_api_key_removes_only_the_key(): void
    {
        $this->assertSame(
            'https://api.harvardartmuseums.org/object?size=1&page=2',
            ApiResponse::withoutApiKey('https://api.harvardartmuseums.org/object?apikey=SECRET&size=1&page=2')
        );
        $this->assertSame(
            'https://api.harvardartmuseums.org/object?size=1',
            ApiResponse::withoutApiKey('https://api.harvardartmuseums.org/object?size=1&apikey=SECRET')
        );
        $this->assertSame(
            'https://api.harvardartmuseums.org/object',
            ApiResponse::withoutApiKey('https://api.harvardartmuseums.org/object?apikey=SECRET')
        );
    }

    public function test_api_response_is_iterable_and_array_accessible(): void
    {
        $response = ApiResponse::fromArray([
            'info' => ['totalrecords' => 25, 'pages' => 13, 'page' => 2, 'totalrecordsperquery' => 2],
            'records' => [['id' => 1, 'title' => 'A'], ['id' => 2, 'title' => 'B']],
            'facets' => ['classification' => ['values' => []]],
        ], ArtObject::class);

        $this->assertCount(2, $response);
        $this->assertContainsOnlyInstancesOf(ArtObject::class, iterator_to_array($response));
        $this->assertSame(['A', 'B'], $response->records()->map->title->all());
        $this->assertSame(25, $response['info']['totalrecords']);
        $this->assertSame('B', $response['records'][1]['title']);
        $this->assertSame(2, $response->getPerPage());
        $this->assertSame(['classification' => ['values' => []]], $response->getFacets());
        $this->assertSame([['id' => 1, 'title' => 'A'], ['id' => 2, 'title' => 'B']], $response->toArray()['records']);
    }
}
