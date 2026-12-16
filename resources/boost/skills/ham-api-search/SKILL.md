---
name: ham-api-search
description: Build, change, or debug search against the Harvard Art Museums API (HAM API) with harvardartmuseums/laravel-hamapi. Use when working with keyword, semantic or hybrid search, filters, facets, sorting, relevance or ranking, "more like this" similarity, or the Objects/People/Exhibitions/Publications/Images facades and query builders, including when results look wrong, a filter has no effect, or a search change may need work in the collection-api Node service behind the API.
---

# HAM API search

Search on a site that uses this package passes through three layers. Work out which layer a change belongs to before you edit anything.

| Layer | What it owns | Where |
|---|---|---|
| The Laravel app | Which builder methods it calls, and how it shows the results | the app's own controllers and services |
| `harvardartmuseums/laravel-hamapi` | Turning builder calls into query-string parameters, caching, pagination, typed records | `vendor/harvardartmuseums/laravel-hamapi/src` (the `README.md` there is the full client reference) |
| `collection-api` (Node, Express, Elasticsearch 9) | Turning parameters into an Elasticsearch query: which fields are searched, boosts, analyzers, filters, facets, sorts, access rules | https://github.com/harvardartmuseums/collection-api |

- Changing what the page asks for (a different filter, page size or facet list) belongs in the app.
- A missing builder method for a parameter the API already accepts belongs in this package. Until it exists, `where('param', $value)` sends any parameter.
- Relevance, new parameters, new facets, new sorts, field boosts or new semantic fields belong in collection-api. No PHP change can fix them.

## Seeing what is actually sent

Look before you change anything. Every search question can be answered by looking at the request and at the Elasticsearch query it became.

1. `$builder->toParameters()` returns the exact parameters this package will send.
2. Add `->where('debug', 1)` and call `->getRaw()`. The API then returns `info.query`, the full Elasticsearch request it ran, and an `_explanation` score breakdown on every record. Use it to explain a ranking and to check a relevance change against real data. Use a small `size`: explanations are large.
3. Add `->where('highlight', 1)` to get a `_highlight` entry on every record, showing which fields matched.
4. With `APP_ENV=local` the logged request URLs include the API key, so you can replay them with `curl`. Elsewhere the key is redacted.

Responses are cached (15 minutes by default). After the API changes, call `fresh()` on the builder or clear the cache, or you will be looking at old results.

## How the API searches

The rules every searchable endpoint shares are summarized here. `references/parameters.md` has the object endpoint's parameters, facets and sorts, and which Elasticsearch field each one hits.

**Keyword** (`keyword()`): available on object, exhibition, publication, gallery, image, audio and video. Plain text runs as a `bool.should` of several `multi_match` tiers (best_fields on title and people, phrase, fuzzy, stemmed, cross_fields, and an object-number `query_string`), each with its own boost. If the text contains Lucene syntax (`"`, `*`, `?`, `~`, `AND`, `OR`, `NOT` or a leading `-term`), it runs as a single `query_string` instead, with `default_operator: AND` and leading wildcards refused. The routing rule is `utils/keyword.js`. Each endpoint's tiers are in its `queries()` in `models/<endpoint>.js`.

**`match`**: `all` (the default) requires every term; `any` requires one. It loosens only the plain-text tiers. The phrase tier and the Lucene branch ignore it.

**`q`**: a raw Lucene `query_string`. It is ignored when `keyword` is set, which is why this package throws a `LogicException` if you combine `keyword()` or `semantic()` with `whereQuery()`, `whereField()`, `whereFieldBetween()`, `updatedSince()` or `accessionYear()`. Use a dedicated filter parameter instead.

**Semantic** (`semantic()`): a `match` query over the model's `semantic_text` fields (`semanticFields` in the model). With `keyword` as well, the API runs both and fuses them with a reciprocal rank fusion (RRF) retriever. Filters apply in both modes.
- Hybrid: `sort` is dropped (Elasticsearch refuses a sort alongside a retriever).
- Semantic only: `sort=random` is skipped, but any other `sort` is applied and replaces the relevance order. Leave `sort` off if you want the closest matches first.
- `info.totalrecords` is less meaningful here; the API sets `next` whenever a page comes back full.

**Similarity** (`similar($id)`, objects and images): one query per signal, returning a list per signal. Filters on the builder restrict the neighbours. Signals are defined in `similarity` in the model.

**Filters** combine with AND. Most term filters follow one pattern:
- `any` / `none`: the field exists / does not.
- All-numeric values (`12|34`): match on the id field.
- Anything else: exact match on the `.exact` keyword field (case and punctuation matter).
- `|` separates values, which combine with OR.
- An unknown value usually returns zero records, not an error. `relatedto` is the exception: a non-numeric value is a 400.

**Facets** (`facets([...], $size)`, objects only): terms aggregations defined in `facets` in `models/objects.js`. Each value comes back with `count`, `active` (whether it is in the matching filter parameter), an `id` when there is one, and per-facet `missing` and `other` counts. `facet_size` is 10 by default and capped at 100.

**Paging**: `size` is capped at 100, and the API cannot page past 10,000 results. Use `lazyById()` to walk larger sets.

**Access**: public keys see only `accesslevel: 1` records, and records with `imagepermissionlevel > 0` lose their images. An owner key sees everything. A record that seems missing may be hidden this way, not unmatched.

**Errors**: Elasticsearch failures come back with HTTP 200 and an `{"error", "status"}` body. This package turns them into an `ApiRequestException`.

## Changing collection-api

When a change belongs in the API:

1. Find the checkout. Look for a `HAM_COLLECTION_API_PATH` environment variable, then a sibling `collection-api` directory. If there is neither, ask the user where it is, or whether to clone https://github.com/harvardartmuseums/collection-api. Do not guess at the source from this file; it summarizes, and the code wins where they differ.
2. Work there on its own branch. Tests (`npm test`, mocha) run against a live Elasticsearch and need the `TEST_API_KEY_*` variables in its `.env`. `test/keyword-parity.test.js` and `test/semantic.test.js` use `debug=1` to assert on the generated query; follow that pattern for new search behaviour.
3. If the app has a way to point at a staging API (`hamapi.base_url`), check the result there through the app before production.
4. When the API gains a parameter, add a builder method for it in this package, with a test and a README entry, so apps stop needing `where()`.

Where things live in collection-api:

| Concern | File |
|---|---|
| Routes and auth | `routes/index.js`, `utils/authorizer.js` |
| Paging, `fields`/`view`, `debug`, `highlight`, sort plumbing, hybrid/RRF, response shape, similarity | `utils/querytools.js` |
| Plain-text vs Lucene routing, `match` | `utils/keyword.js` |
| Facet aggregations and formatting | `utils/facetbuilder.js` |
| Per-endpoint fields, keyword tiers, filters, facets, sorts, views, semantic fields, access rules | `models/<endpoint>.js` |
