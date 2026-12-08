# Manual Performance Flags

Use this reference as a checklist during a manual audit. These are candidate flags, not automatic findings. Report a flag only after reading the relevant code and connecting it to a real execution path.

## Table Of Contents

- Audit stance
- First load, bundles, and assets
- Frontend rendering and state
- Data fetching and network behavior
- Lists, tables, editors, charts, and heavy UI
- CSS, layout, and animation
- Browser storage, workers, and main-thread work
- Backend APIs and server runtime
- Database and query access
- Caching
- Queues, jobs, and backpressure
- Realtime, sync, and collaboration
- Memory and resource lifecycle
- Observability and performance tests
- Finding quality bar

## Audit Stance

- Prefer "confirmed finding" when code evidence shows an expensive path can run in realistic use.
- Prefer "risk" when the code shape is suspicious but runtime frequency, data size, or traffic is unknown.
- Do not claim "slow" solely because code looks complex.
- Do not claim "fine" solely because code is idiomatic.
- Always ask what the code scales with: users, tenants, rows, rendered items, open tabs, message rate, payload size, file size, or retry count.

## First Load, Bundles, And Assets

Look for:

- Large dependencies imported from app roots, layouts, providers, or global state modules.
- Rarely used features loaded in the initial route instead of lazy-loaded.
- Route-level code splitting absent or defeated by shared barrels.
- Barrel files that import everything and prevent tree shaking.
- Full-library imports where narrow imports exist, such as date, charting, editor, icon, PDF, spreadsheet, map, syntax highlighting, or crypto libraries.
- Client bundles containing server-only SDKs, admin SDKs, CLIs, test helpers, mocks, or Node polyfills.
- Legacy browser targets that force heavy transpilation or polyfills without a product reason.
- Duplicate libraries for the same job, such as multiple date, markdown, chart, editor, or styling systems.
- Source maps, debug helpers, story fixtures, or development-only code served to production users.
- CSS shipped globally when only needed for a route or component.
- CSS-in-JS runtime costs on large surfaces where static extraction exists in the stack.
- Fonts with many weights/styles instead of variable fonts or a small subset.
- Font preloads missing `crossorigin` when the CSS font request requires it.
- No `font-display` strategy, causing invisible text or late layout shift.
- Images lacking responsive sizes, width/height, lazy loading, or modern formats.
- Huge SVGs inlined into common components.
- Videos, animations, or Lottie files loaded before the user asks for them.
- Third-party scripts in the critical path.
- Preload/prefetch hints that pull too much or pull the wrong thing.
- CDN/cache headers that make hashed static assets revalidate unnecessarily.

Questions:

- What must load before the first useful paint?
- Which imports are in the root path only because of convenience?
- Which assets are needed for the current route versus later?
- Does the cache key change only when content changes?

## Frontend Rendering And State

Look for:

- Global context providers whose value changes frequently and re-render large subtrees.
- Store updates that replace broad objects instead of updating narrow fields.
- Selectors that return new objects or arrays on every read.
- Derived filtering, sorting, grouping, markdown parsing, schema validation, or formatting inside render for large collections.
- `useEffect` chains that set state after render and cause extra passes.
- Effects that fetch per child row/card instead of batching or loading at the parent boundary.
- `setState` inside loops, subscriptions, scroll handlers, resize handlers, or animation callbacks.
- Components memoized while receiving unstable object/function props from parents.
- `JSON.stringify` used for dependency arrays, cache keys, deep comparison, or render-time equality.
- Large lists rendered without virtualization, pagination, windowing, or progressive disclosure.
- Unstable keys, index keys on reorderable lists, or keys that force remounts.
- Controlled inputs that update global state on every keystroke for large forms.
- Expensive validation or formatting on every keypress without debounce or incremental logic.
- Layout reads during render or repeated `getBoundingClientRect`/computed style reads after writes.
- Browser APIs called synchronously in render, including `localStorage`, large date formatting, or feature detection loops.
- Many independent subscriptions to the same high-frequency source.
- Suspense/loading boundaries that blank large UI regions for small refetches.
- Hydration work duplicated between server and client.

Questions:

- What re-renders when one row, cell, field, or message changes?
- Does the update cost scale with changed data or visible data?
- Does the visible data scale with total tenant/workspace data?
- Can work move to a selector, memoized index, worker, cache, or narrower component boundary?

## Data Fetching And Network Behavior

Look for:

- Fetch waterfalls caused by parent fetch, then child fetch, then nested child fetch.
- Sequential requests that could be parallel without changing semantics.
- N+1 HTTP calls from list items, table cells, cards, or resolver fields.
- Missing request deduplication for identical queries.
- No caching or overly short cache TTLs for stable reference data.
- Global refetch on focus, route change, reconnect, or mutation where targeted invalidation is possible.
- Polling broad datasets when push, delta sync, long polling, or narrower polling would work.
- Large payloads where views need only a few fields.
- Endpoints returning complete nested graphs by default.
- No pagination, cursoring, server-side filtering, or search limits.
- Offset pagination on large mutable datasets where cursor pagination is needed.
- Upload/download paths buffering whole files in memory.
- JSON payloads used for very large tabular, binary, or streaming data without a reason.
- Compression missing for large text responses.
- Cache keys missing tenant/user/permission dimensions or including too many high-cardinality dimensions.
- Abort/cancellation missing for stale searches, route changes, or autocomplete.
- Retry policies without jitter, cap, or idempotency.

Questions:

- Which requests block first interaction?
- Can the user see stale/local data while validation happens?
- What is the worst-case payload size?
- Does a mutation invalidate the whole world or only affected records?

## Lists, Tables, Editors, Charts, And Heavy UI

Look for:

- Data grids rendering all rows or all columns when only a viewport is visible.
- Cell renderers that parse, format, fetch, measure, or allocate heavily.
- Table sort/filter/group operations running on every render.
- Expand/collapse or selection state stored in a way that re-renders every row.
- Rich text editors initialized for every list item instead of only the active editor.
- Markdown, syntax highlighting, diffing, or ProseMirror/Monaco/CodeMirror work on inactive content.
- Charts re-created from scratch instead of updating datasets.
- Chart data aggregation in the browser for datasets the server/database can aggregate.
- Drag/drop libraries attached globally or doing layout measurement for large lists.
- Canvas/WebGL scenes that do not pause when hidden.
- Infinite scroll without bounded memory or item cleanup.

Questions:

- What is the max rendered item count?
- What happens at 1,000, 10,000, or 100,000 records?
- Does the component preserve identity, or does it remount expensive children?

## CSS, Layout, And Animation

Look for:

- `transition: all`.
- Animations of `width`, `height`, `top`, `left`, `right`, `bottom`, `margin`, `padding`, `border-width`, or other layout-triggering properties.
- Large animated shadows, filters, blurs, backdrop filters, or gradients on big surfaces.
- Hover effects on dense lists that trigger layout for neighboring rows.
- JavaScript animation loops that mutate layout properties.
- Reading layout immediately after writing style in the same frame.
- Missing `contain`, `content-visibility`, or virtualization around large offscreen sections where appropriate.
- Sticky/fixed elements with expensive descendants on scroll.
- Scroll/resize/mousemove handlers that are not throttled, debounced, passive, or scoped.
- Animations that run while hidden, offscreen, minimized, or under `prefers-reduced-motion`.
- Long transition durations on frequently used productivity interactions.

Questions:

- Can the animation use `transform` and `opacity`?
- Does the motion explain spatial origin or just delay the user?
- Does a hover/update in one row cause layout for the list?

## Browser Storage, Workers, And Main-Thread Work

Look for:

- Large synchronous `localStorage` reads/writes on startup, render, or hot interactions.
- Full-store `JSON.parse`/`JSON.stringify` on every update.
- IndexedDB transactions per item where batching is possible.
- Hydrating all records when the route needs only a subset.
- Search indexes rebuilt on every boot or every mutation.
- CPU-heavy parsing, compression, encryption, image processing, diffing, or import/export on the main thread.
- Web workers used but fed with huge clone payloads instead of transferable objects or smaller messages.
- Worker results applied as one giant UI update.
- No backpressure between worker production and UI consumption.

Questions:

- What blocks the main thread before the app becomes interactive?
- Can work be chunked, deferred, indexed, cached, or moved to a worker?
- Is the cost paid once, per route, per row, per keystroke, or per update?

## Backend APIs And Server Runtime

Look for:

- Request handlers doing work that belongs in a background job.
- Sequential `await` chains for independent I/O.
- Unbounded `Promise.all` over user-controlled arrays.
- CPU-heavy JSON transforms, markdown rendering, PDF/image generation, compression, encryption, or diffing on the request path.
- Synchronous filesystem, crypto, compression, child process, or logging calls in Node request handlers.
- Large response assembly in memory instead of streaming or pagination.
- Excessive validation/serialization of large nested objects.
- Per-request construction of expensive clients, schemas, regexes, templates, or caches.
- Missing timeouts for outbound calls.
- Retries that multiply load during dependency failure.
- Chatty internal service calls in loops.
- Logging complete payloads or large objects on hot paths.
- Auth/permission checks that query repeatedly per row instead of batching.
- Rate limits that protect external APIs but not internal expensive paths.

Questions:

- What does the endpoint do at p95/p99 payload sizes?
- Which work is CPU-bound versus I/O-bound?
- Are concurrency limits explicit?
- Does failure mode increase load?

## Database And Query Access

Look for:

- N+1 queries from resolvers, serializers, permission checks, or ORM relation access.
- `SELECT *` on wide or growing tables.
- Missing `LIMIT` on list/search/admin/export endpoints.
- Offset pagination on large tables.
- Filtering/sorting on columns without useful indexes.
- Non-sargable predicates: functions on indexed columns, leading wildcard `LIKE`, implicit casts, unindexed JSON extraction, broad `OR` conditions.
- Huge `IN` lists or repeated single-row lookups instead of joins/temp tables/batching.
- Counts over large filtered datasets on every page load.
- Joins that multiply rows before filtering.
- Sorting large result sets in the database without index support.
- Transactions held across network calls, file work, sleeps, user callbacks, or long loops.
- Locks acquired in inconsistent order.
- Serializable/high isolation used broadly without a measured reason.
- Missing indexes on foreign keys used for joins or cascades.
- Too many indexes on high-write tables without read justification.
- JSON/array columns queried frequently without appropriate indexes or generated columns.
- Partitioned tables queried without partition-pruning predicates.
- Migrations that backfill or rewrite large tables in one transaction.
- Deleting/updating large ranges synchronously on user requests.

Questions:

- What is the expected cardinality before and after each filter?
- Does the query plan start from the selective predicate?
- Does the ORM generate the query shape the code implies?
- Does the endpoint need exact counts, or would cursors/estimates work?

## Caching

Look for:

- Stable reference data fetched repeatedly without cache.
- Cache keys missing tenant, user, locale, permissions, feature flags, or data version.
- Cache keys including request noise that destroys hit rate.
- Cache invalidation that clears an entire namespace for one record change.
- Cache stampede risk on popular keys.
- No stale-while-revalidate or single-flight behavior for expensive recomputation.
- Caching mutable personalized data without correctness boundaries.
- Redis/memcache calls per row instead of bulk gets.
- Very large cache values that are expensive to serialize, transfer, or evict.
- No negative caching for repeated misses where safe.
- Client cache and server cache fighting each other with inconsistent TTLs.

Questions:

- Is the cache protecting the expensive work or merely caching after the damage?
- What happens when the cache is cold?
- Can invalidation be narrower?

## Queues, Jobs, And Backpressure

Look for:

- User requests waiting for email, webhooks, enrichment, indexing, export, notifications, or analytics.
- Jobs that load entire tenants/tables into memory.
- Jobs with unbounded fanout.
- Retry loops without exponential backoff, jitter, max attempts, or poison-message handling.
- Non-idempotent jobs that become dangerous under retry.
- No concurrency limits per tenant/user/integration.
- No backpressure from downstream APIs, databases, queues, or websocket fanout.
- Cron jobs that scan everything instead of using cursors/watermarks.
- Large batches in a single transaction.
- Job progress stored in memory rather than durable state for long work.

Questions:

- What limits work per tenant and per time window?
- Can a single bad customer or integration starve the system?
- Is retry behavior cheaper or more expensive than the original failure?

## Realtime, Sync, And Collaboration

Look for:

- Sending full snapshots when deltas would work.
- Broadcasting to all clients instead of affected rooms/tenants/documents.
- Per-client database reads during fanout.
- No cursor, sequence, or resume protocol after disconnect.
- Unbounded in-memory presence/session maps.
- Applying remote updates by replacing whole lists or documents.
- Conflict resolution that does expensive full-document merges on each keystroke.
- Recomputing indexes/search for every event.
- WebSocket messages with large nested payloads.
- No throttling/coalescing for high-frequency edits, cursor movement, presence, or progress updates.

Questions:

- Does cost scale with connected clients, changed records, visible records, or total records?
- What happens after reconnect from a long offline period?
- Can updates be coalesced without harming correctness?

## Memory And Resource Lifecycle

Look for:

- Event listeners, subscriptions, observers, sockets, timers, intervals, workers, or animation frames not cleaned up.
- Caches/maps keyed by request/user/document without TTL or eviction.
- Global arrays accumulating logs, metrics, jobs, promises, or messages.
- DOM nodes retained by closures after unmount.
- Blob URLs not revoked.
- File handles, DB clients, streams, or browser contexts not closed.
- Large objects captured in closures for long-lived callbacks.
- Repeated image/canvas/chart/editor instances without destroy/dispose.
- Server-side per-request data stored in module-level state.

Questions:

- What owns this resource?
- When is it released?
- What bounds the collection?

## Observability And Performance Tests

Look for:

- No web vitals, long-task, bundle size, route timing, or interaction timing instrumentation.
- No p95/p99 latency split by route/endpoint/tenant/operation.
- No payload-size metrics.
- No query timing, query count, or slow-query logging around hot endpoints.
- No job duration, queue depth, retry, or dead-letter metrics.
- No cache hit-rate metrics.
- No load tests or fixtures representing large tenants/workspaces.
- No performance budgets in CI for bundle size, Lighthouse, route timings, or query counts.
- Tests that assert correctness but make N+1 or unbounded-query regressions easy.

Questions:

- Could the team see this regression before customers report it?
- Is there a representative large fixture?
- What metric would prove the proposed fix worked?

## Finding Quality Bar

A strong finding includes:

- A specific user-visible or operational path.
- File and line evidence.
- The scaling dimension.
- Why existing guards do or do not bound the work.
- A practical fix direction.
- A verification plan, such as unit test, integration test, query plan, profiling trace, load test, or production metric.

Avoid:

- "This might be slow" without path or scale.
- "Use memoization" without explaining invalidation and render scope.
- "Add caching" without a key, TTL, invalidation, and correctness boundary.
- "Add an index" without predicate/order/cardinality evidence.
- "Move to a worker" without showing main-thread CPU work.
- "Use virtualization" without item count or viewport evidence.
