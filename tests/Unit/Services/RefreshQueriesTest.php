<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Tests\Unit\Services;

use Harvardartmuseums\HamAPI\Contracts\HamApiClientInterface;
use Harvardartmuseums\HamAPI\DTOs\ArtObject;
use Harvardartmuseums\HamAPI\Services\Builders\GalleryQueryBuilder;
use Harvardartmuseums\HamAPI\Services\Builders\GenericQueryBuilder;
use Harvardartmuseums\HamAPI\Services\Builders\ObjectQueryBuilder;
use Harvardartmuseums\HamAPI\Services\Builders\PersonQueryBuilder;
use Harvardartmuseums\HamAPI\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use LogicException;

/**
 * Covers the last-updated window filters and keyset pagination used by
 * refresh/sync jobs, end to end through the real client with a faked API.
 */
class RefreshQueriesTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function objects(): ObjectQueryBuilder
    {
        return new ObjectQueryBuilder(app(HamApiClientInterface::class));
    }

    public function test_updated_since_sends_an_inclusive_utc_clause_in_q(): void
    {
        $params = $this->objects()
            ->updatedSince(Carbon::parse('2026-12-01 10:30:00', 'America/New_York'))
            ->toParameters();

        $this->assertSame('lastupdate:>=2026-12-01T15\:30\:00Z', $params['q']);
    }

    public function test_updated_within_is_relative_to_now(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03T12:00:00Z'));

        $params = $this->objects()->updatedWithin('2 days')->toParameters();

        $this->assertSame('lastupdate:>=2026-12-01T12\:00\:00Z', $params['q']);
    }

    public function test_updated_between_and_existing_query_are_anded(): void
    {
        $params = $this->objects()
            ->query('title:dog')
            ->updatedBetween('2026-12-01T00:00:00Z', '2026-12-02T00:00:00Z')
            ->toParameters();

        $this->assertSame(
            '(title:dog) AND lastupdate:>=2026-12-01T00\:00\:00Z AND lastupdate:<2026-12-02T00\:00\:00Z',
            $params['q']
        );
    }

    public function test_query_clauses_cannot_be_combined_with_keyword(): void
    {
        $this->expectException(LogicException::class);

        $this->objects()->keyword('dog')->updatedWithin('1 day')->toParameters();
    }

    public function test_lazy_by_id_pages_with_id_keyset_until_exhausted(): void
    {
        $pages = [
            ['info' => ['totalrecords' => 5], 'records' => [['id' => 10], ['id' => 11]]],
            ['info' => ['totalrecords' => 3], 'records' => [['id' => 12], ['id' => 15]]],
            ['info' => ['totalrecords' => 1], 'records' => [['id' => 20]]],
        ];
        Http::fake(['*' => Http::sequence(array_map(fn ($p) => Http::response($p), $pages))]);

        $ids = $this->objects()
            ->updatedSince('2026-12-01T00:00:00Z')
            ->page(7)
            ->lazyById(2)
            ->map(fn (ArtObject $object) => $object->getId())
            ->all();

        $this->assertSame([10, 11, 12, 15, 20], $ids);
        Http::assertSentCount(3);

        $sent = Http::recorded()->map(fn ($pair) => $pair[0])->values();
        $this->assertSame('lastupdate:>=2026-12-01T00\:00\:00Z', $sent[0]['q']);
        $this->assertSame('lastupdate:>=2026-12-01T00\:00\:00Z AND id:>11', $sent[1]['q']);
        $this->assertSame('lastupdate:>=2026-12-01T00\:00\:00Z AND id:>15', $sent[2]['q']);
        foreach ($sent as $request) {
            $this->assertSame('id', $request['sort']);
            $this->assertSame('asc', $request['sortorder']);
            $this->assertSame('2', (string) $request['size']);
            $this->assertArrayNotHasKey('page', $request->data());
        }
    }

    public function test_lazy_by_id_stops_on_an_empty_result(): void
    {
        Http::fake(['*' => Http::response(['info' => ['totalrecords' => 0], 'records' => []])]);

        $this->assertSame([], $this->objects()->lazyById()->all());
        Http::assertSentCount(1);
    }

    public function test_chunk_by_id_can_stop_early(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push(['info' => ['totalrecords' => 4], 'records' => [['id' => 1], ['id' => 2]]])
            ->push(['info' => ['totalrecords' => 2], 'records' => [['id' => 3], ['id' => 4]]]),
        ]);

        $seen = [];
        $completed = $this->objects()->chunkById(2, function (Collection $records, int $page) use (&$seen) {
            $this->assertContainsOnlyInstancesOf(ArtObject::class, $records);
            $seen[$page] = $records->map->getId()->all();

            return false;
        });

        $this->assertFalse($completed);
        $this->assertSame([1 => [1, 2]], $seen);
    }

    public function test_fresh_bypasses_the_cache(): void
    {
        config(['hamapi.cache.enabled' => true]);
        app()->forgetInstance(HamApiClientInterface::class);
        Http::fake(['*' => Http::response(['info' => ['totalrecords' => 0], 'records' => []])]);

        $this->objects()->classification('Prints')->get();
        $this->objects()->classification('Prints')->get();
        Http::assertSentCount(1);

        $this->objects()->classification('Prints')->fresh()->get();
        Http::assertSentCount(2);
    }

    public function test_person_filters_are_sent_as_query_clauses(): void
    {
        Http::fake(['*' => Http::response(['info' => ['totalrecords' => 0], 'records' => []])]);

        (new PersonQueryBuilder(app(HamApiClientInterface::class)))
            ->role('Artist')
            ->culture(['French', 'Dutch'])
            ->minObjectCount(10)
            ->get();

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/person')
            && $request['q'] === 'roles.role:"Artist" AND culture:("French" OR "Dutch") AND objectcount:[10 TO *]'
            && ! isset($request->data()['role']));
    }

    public function test_used_by_sends_group_prefix(): void
    {
        Http::fake(['*' => Http::response(['info' => ['totalrecords' => 0], 'records' => []])]);

        (new GalleryQueryBuilder(app(HamApiClientInterface::class)))->usedBy(5)->get();

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/gallery?')
            && $request['usedby'] === 'group:5');
    }

    public function test_size_cap_depends_on_the_endpoint(): void
    {
        $client = app(HamApiClientInterface::class);

        $this->assertSame(100, $this->objects()->size(500)->toParameters()['size']);
        $this->assertSame(500, (new GenericQueryBuilder($client, 'classification'))->size(500)->toParameters()['size']);
        $this->assertSame(1000, (new GenericQueryBuilder($client, 'image'))->size(5000)->toParameters()['size']);
    }

    public function test_generic_builder_uses_irregular_plurals(): void
    {
        Http::fake(['*' => Http::response(['info' => ['totalrecords' => 0], 'records' => []])]);
        $client = app(HamApiClientInterface::class);

        (new GalleryQueryBuilder($client))->get();
        (new GenericQueryBuilder($client, 'century'))->get();
        (new GenericQueryBuilder($client, 'annotation'))->get();

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/gallery?'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/century?'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/annotation?'));
    }
}
