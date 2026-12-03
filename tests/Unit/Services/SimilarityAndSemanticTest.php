<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Tests\Unit\Services;

use Harvardartmuseums\HamAPI\Contracts\HamApiClientInterface;
use Harvardartmuseums\HamAPI\DTOs\ArtObject;
use Harvardartmuseums\HamAPI\DTOs\Image;
use Harvardartmuseums\HamAPI\DTOs\SimilarResults;
use Harvardartmuseums\HamAPI\Facades\Images;
use Harvardartmuseums\HamAPI\Facades\Objects;
use Harvardartmuseums\HamAPI\Facades\People;
use Harvardartmuseums\HamAPI\Services\BrowseService;
use Harvardartmuseums\HamAPI\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use LogicException;

class SimilarityAndSemanticTest extends TestCase
{
    private const OBJECT_SIMILAR = [
        'visual' => [['id' => 10, '_score' => 0.9], ['id' => 11, '_score' => 0.8], ['id' => 12, '_score' => 0.7]],
        'concrete' => [['id' => 11, '_score' => 0.95], ['id' => 13, '_score' => 0.9]],
        'interpretive' => [['id' => 11, '_score' => 0.9], ['id' => 10, '_score' => 0.85]],
        'mixed' => [],
    ];

    public function test_similar_hits_the_similar_endpoint_with_builder_filters(): void
    {
        Http::fake(['*' => Http::response(self::OBJECT_SIMILAR)]);

        $results = Objects::classification('Paintings')->hasImage()->limit(5)->fields(['id', 'title'])->similar(299843);

        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), '/object/299843/similar?')
                && $request['classification'] === 'Paintings'
                && (string) $request['hasimage'] === '1'
                && (string) $request['size'] === '5'
                && $request['fields'] === 'id,title';
        });

        $this->assertInstanceOf(SimilarResults::class, $results);
        $this->assertSame(['visual', 'concrete', 'interpretive', 'mixed'], $results->signalNames());
        $this->assertContainsOnlyInstancesOf(ArtObject::class, $results->signal('visual'));
        $this->assertSame(0.95, $results->signal('concrete')->first()->getScore());
        $this->assertFalse($results->has('mixed'));
        $this->assertTrue($results->signal('nope')->isEmpty());
        $this->assertSame([10, 11, 12, 13], $results->ids());
    }

    public function test_fused_ranks_records_that_several_signals_agree_on_first(): void
    {
        $results = SimilarResults::fromArray(self::OBJECT_SIMILAR, ArtObject::class);

        // 11 appears in three signals, 10 in two, 12 and 13 in one each.
        $this->assertSame([11, 10, 13, 12], $results->fused()->map->getId()->all());
        $this->assertSame([11, 10], $results->fused(2)->map->getId()->all());
        $this->assertSame([10, 11, 12], $results->fused(signals: ['visual'])->map->getId()->all());
        // Weighting one signal heavily lets its top hit win.
        $this->assertSame(13, $results->fused(weights: ['concrete' => 10.0])->map->getId()->all()[1]);
    }

    public function test_image_similarity_returns_image_records(): void
    {
        Http::fake(['*' => Http::response([
            'semantic' => [['id' => 1, 'baseimageurl' => 'https://nrs.harvard.edu/a']],
            'perceptual' => [['id' => 2]],
            'color' => [],
        ])]);

        $results = Images::query()->similar(288993);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/image/288993/similar'));
        $this->assertInstanceOf(Image::class, $results->signal('semantic')->first());
        $this->assertSame('https://nrs.harvard.edu/a?height=100', $results['semantic'][0]->getUrl(height: 100));
    }

    public function test_similarity_is_rejected_on_unsupported_endpoints(): void
    {
        $this->expectException(LogicException::class);

        People::query()->similar(1);
    }

    public function test_browse_service_similar_applies_browse_filters(): void
    {
        Http::fake(['*' => Http::response(self::OBJECT_SIMILAR)]);

        app(BrowseService::class)->similar(299843, ['onview' => true, 'classification' => 'Prints', 'q' => 'ignored'], 6);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/object/299843/similar?')
            && $r['gallery'] === 'any'
            && $r['classification'] === 'Prints'
            && (string) $r['size'] === '6'
            && ! isset($r->data()['keyword']));
    }

    public function test_semantic_and_hybrid_search_parameters(): void
    {
        $params = Objects::semantic('a landscape with mountains')->keyword('painting')->match('any')->toParameters();

        $this->assertSame([
            'semantic' => 'a landscape with mountains',
            'keyword' => 'painting',
            'match' => 'any',
        ], $params);
    }

    public function test_semantic_search_is_rejected_where_unsupported(): void
    {
        $this->expectException(LogicException::class);

        People::semantic('impressionist painters');
    }

    public function test_query_clauses_cannot_be_combined_with_semantic(): void
    {
        $this->expectException(LogicException::class);

        Objects::semantic('dogs')->updatedWithin('1 day')->toParameters();
    }

    public function test_invalid_match_mode_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Objects::match('some');
    }

    public function test_facets_use_the_api_parameter_names(): void
    {
        $params = Objects::facets(['classification', 'century'], 25)->toParameters();

        $this->assertSame(['facets' => 'classification,century', 'facet_size' => 25], $params);
    }

    public function test_paginate_returns_a_length_aware_paginator_of_records(): void
    {
        $this->app->instance('request', HttpRequest::create('/collection?page=3'));
        Http::fake(['*' => Http::response([
            'info' => ['totalrecords' => 95, 'pages' => 10, 'page' => 3],
            'records' => [['id' => 21], ['id' => 22]],
        ])]);

        $paginator = Objects::classification('Prints')->paginate(10);

        Http::assertSent(fn (Request $r) => (string) $r['page'] === '3' && (string) $r['size'] === '10');
        $this->assertInstanceOf(LengthAwarePaginator::class, $paginator);
        $this->assertSame(95, $paginator->total());
        $this->assertSame(3, $paginator->currentPage());
        $this->assertSame(10, $paginator->lastPage());
        $this->assertContainsOnlyInstancesOf(ArtObject::class, $paginator->items());
    }

    public function test_count_and_exists_request_no_records(): void
    {
        Http::fake(['*' => Http::response(['info' => ['totalrecords' => 4], 'records' => []])]);

        $this->assertTrue(Objects::classification('Prints')->exists());
        Http::assertSent(fn (Request $r) => (string) $r['size'] === '0');
    }

    public function test_request_log_never_contains_the_api_key(): void
    {
        config(['hamapi.logging.enabled' => true, 'hamapi.api_key' => 'SECRET-KEY']);
        app()->forgetInstance(HamApiClientInterface::class);
        Http::fake(['*' => Http::response(['info' => ['totalrecords' => 0], 'records' => []])]);

        $logged = [];
        Log::listen(function ($message) use (&$logged) {
            $logged[] = json_encode([$message->message, $message->context]);
        });

        Objects::classification('Prints')->get();

        $this->assertNotEmpty($logged);
        foreach ($logged as $line) {
            $this->assertStringNotContainsString('SECRET-KEY', $line);
        }
    }
}
