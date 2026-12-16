# /object parameters

Read from collection-api's `models/objects.js` and `utils/querytools.js`. If the source disagrees with this file, the source is right; update this file.

## Common to every list endpoint

| Parameter | Builder | Effect |
|---|---|---|
| `size` | `size()`, `limit()` | Records per page. Default 10, maximum 100. |
| `page` / `from` | `page()`, `offset()`, `from()` | `page` wins over `from`. Nothing past 10,000 results. |
| `fields` | `fields()` | `_source` includes. `id`, `imagepermissionlevel` and `accesslevel` are always added. |
| `view` | `where('view', …)` | A named field set when `fields` is absent: `core`, `stats`, `images`, `provenance`, `minimal`. |
| `sort`, `sortorder` | `sort()`, `sortOrder()` | See Sorts. `sort=random` or `random:<seed>` wraps the query in `function_score`. |
| `id` | `where('id', …)` | `any`, or `1|2|3`. |
| `q` | `search()`, `whereQuery()`, `whereField()` | Lucene `query_string`. Ignored when `keyword` is set. |
| `keyword`, `match`, `semantic` | `keyword()`, `match()`, `semantic()` | See SKILL.md. |
| `facets`, `facet_size` | `facets()` | Comma list or `all`. |
| `aggregation` | `aggregations()` | Raw Elasticsearch aggregations as JSON; returned under `aggregations`. |
| `debug` | `where('debug', 1)` | Adds `info.query` and a per-record `_explanation`. |
| `highlight` | `where('highlight', 1)` | Adds a per-record `_highlight`. |

## Object filters

"Standard" means the `any` / `none` / numeric-ids / exact-names pattern from SKILL.md.

| Parameter | Builder | Elasticsearch field(s) | Notes |
|---|---|---|---|
| `classification` | `classification()` | `classificationid` / `classification.exact` | standard |
| `worktype` | `worktype()` | `worktypes.worktypeid` / `worktypes.worktype.exact` | standard |
| `culture` | `culture()` | `terms.culture.id` / `terms.culture.name.exact` | standard |
| `century` | `century()` | `terms.century.id` / `terms.century.name.exact` | standard |
| `technique` | `technique()` | `techniqueid` / `technique.exact` | standard |
| `medium` | `medium()` | `terms.medium.id` / `terms.medium.name.exact` | standard |
| `support` | `where('support', …)` | `terms.support.id` / `terms.support.name.exact` | standard |
| `period` | `period()` | `periodid` / `period.exact` | standard |
| `place` | `place()` | `terms.place.id` / `terms.place.name.exact` | standard |
| `topic` | `where('topic', …)` | `terms.topic.id` / `terms.topic.name.exact` | standard |
| `group` | `group()` | `groupings.groupid` / `groupings.name.exact` | A name is one value; `|` is not split. |
| `person` | `person()` | `people.personid` | A non-numeric value is a `query_string` on `people.displayname`, so it is fuzzy, not exact. |
| `role` | `where('role', …)` | `people.role` | `any` / `none` / list |
| `color` | `color()` | nested `colors.color` | Hex values, e.g. `#ff0000`. |
| `gallery` | `gallery()`, `onView()` | `gallery.gallerynumber`, and `gallery.galleryid` when all-numeric | `onView()` sends `gallery=any`. |
| `exhibition`, `publication`, `image`, `video`, `audio` | `exhibition()`, `where()` | `exhibitions.exhibitionid`, `images.imageid`, … | `any` / `none` / ids only |
| `relatedto` | `relatedTo()` | nested `related.objectid` | One numeric id, `any` or `none`. Anything else is a 400. |
| `hasimage` | `hasImage()` | `primaryimageurl` exists | `0` inverts it. |
| `objectnumber` | `objectNumber()` | `query_string` on `objectnumber.exact` | |
| `title` | `where('title', …)` | `query_string` on `titles.title` | |
| `exact_title` | `exactTitle()` | `term` on `titles.title.exact` | |
| `yearmade` | `dateRange()` | `datebegin <= end` and `dateend >= start` | `1850-1900` or a single year; overlap, not containment. |
| `before` / `after` | `where('before', …)` | `dateend <` / `datebegin >` | `field:value` targets any field, e.g. `after=lastupdate:2026-01-01`. Exclusive. |
| `division`, `department`, `style`, `state`, `accessionmethod`, `verificationlevel` | `division()`, `department()`, `verificationLevel()`, `where()` | the field of the same name | `any` / `none` / list, exact values only (no id form) |

Every non-owner query also gets a `term` filter of `accesslevel: 1`.

## Object facets

`classification`, `worktype`, `culture`, `century`, `technique`, `medium`, `support`, `grouping` (filter parameter `group`), `period`, `place`, `gallery`, `color` (nested), `division`, `verificationlevel`, `topic`, `accessionmethod`, `department`, `style`, `state`.

Facets on `terms.*.facetkey` and `groupings.facetkey` store `<id>|<path>|<name>` keywords so the id stays paired with its value. The API splits these into `id`, `path` and `value`.

## Object sorts

`sort` takes a name, and `sortorder` takes `asc` (the default) or `desc`. These names are mapped:

| `sort` | Field(s) |
|---|---|
| `dated` | `datebegin` ascending, `dateend` descending |
| `pageviews` | `totalpageviews` |
| `lastupdate` | `lastupdate` |
| `accession` | `accessionyear` |
| `rank` | `rank` |
| `objectnumber` | `sortnumber` (missing last), then `objectid` |

Any other name sorts on the field of that name. Without `sort`, results are in relevance order (or index order for `match_all`).

## Other searchable endpoints

exhibition, publication, gallery, image, audio and video accept `keyword`, `match` and `semantic`. Their fields, filters and sorts are in `models/<endpoint>.js`. Only object has `facets`. Only object and image have `similarity`. Image signals: `semantic`, `perceptual`, `color`.
