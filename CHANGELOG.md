# Changelog

Every delivered pipeline adds an entry here with its ticket number (`/pipeline:complete`). Tickets live in the private planning repo; old AIC's are cited as "AIC #N".

## Unreleased

## 0.1.15 — 2026-12-05

### Added

- `Badge` takes a `BadgeTone` (Accent by default, Neutral, Success), rendered as `aic-badge--<tone>` for the theme to
  style, and a `TableCell`'s `parts` hold components, such as a toned badge, in place of its text, so an app colours a
  status in a list without copying the Table's markup (#416).
- `bin/aic workflow:waive <rule> "<reason>"`, the operator's, from a terminal only: one house rule's broken verdict
  holds as waived for the open run, its reason recorded as a `rule.waived` event and shown in the row's summary (#409).

### Changed

- The made row counts a file an earlier run on the same ticket made, when that run was archived unfinished by
  `workflow:reset`, so the operator's commit of kept work no longer fails the next run's ledger check (#407).
- Pint writes a multi-catch as `catch (A | B $e)`, as PHPCS asks; the shipped `pint.json` stub carries the same rule,
  so the two fixers no longer undo each other (#412).

### Fixed

- gate:23 masks a relative age (`4 h ago`, `25 min ago`, `just now`) as it masks a time: its two passes read the clock
  a minute or more apart, so a page listing ages failed whenever one crossed a unit between them (#417).
- The build writes a handler service that two or more modules wire alike once, in `SharedHandlerServices`, which their
  handler parts and services call: three modules taking the same exported reader, view and `Actors` cloned 43 lines
  across their `<M>HandlerServices`, and gate:14 failed on `build/generated/` (#414).
- The shipped `gate-suite` house rule lets `phpcs.xml.dist` lose a module's root when the run deletes that module's
  manifest; any other lost line still breaks it (#415).

## 0.1.14 — 2026-12-05

### Fixed

- A generated `<M>Exports` method names each root it takes for its type (`$requestFactory`, `$streamFactory`), as
  Rector does; the accessor's name (`$requests`) failed gate:7 on a file the build owns (#411).

## 0.1.13 — 2026-12-05

### Fixed

- The build writes a long `<M>Exports` signature one root per line: a module exporting a client built from the four
  outbound roots wrote a 175-character line that gate:11 refused (#408).

## 0.1.12 — 2026-12-05

### Added

- `Upstream::requestWithBody()` builds a request with a body and its `Content-Type`, so an app client never calls a
  PSR-7 wither (typed as the message on the compiled site, and not narrowable in a Service). `make:client` writes a
  `post()` beside `get()` (#405).

### Fixed

- `make:client` prints the `composer require` of `psr/http-client` and `psr/http-factory`, which gate:3 needs once a
  client names their interfaces (#404).
- The fixture's `/notes/relations` counts mentions made at or after the note, so gate:23's SQLite pass no longer
  differs when PHP and the compiled site land the inserts on different sides of a clock tick (#405).

## 0.1.11 — 2026-12-05

### Fixed

- gate:23 runs on an app that has stored no file yet: on SQLite it copied `var/storage` before the PHP run, and
  a fresh app has none, so the gate died; the copy now starts from an empty storage (#403).
- gate:26 admits `.aic/made.jsonl`, the made ledger the workflow engine writes and commits for each make, in an
  app's shell; every app run that made a file failed gate:26 on it (#401).

### Added

- `InputValues::postedList()` and `queryList()` read a field sent as a list (`name[]`), filled by
  `RequestInputs`, so a Form or Service never reparses the body for one; the ledger's `/ledger/sanitize` sanitizes
  each posted snippet (#399).
- `TesseraProps::forTesseraRequest()` and `unchangedFor()` read a component's verified props and its unchanged version
  from a `TesseraRequest`, so a Form or Service holding values asks AIC instead of copying the two reads; `forTarget()`
  and `unchanged()` call them (#400).

## 0.1.10 — 2026-12-04

### Fixed

- gate:23's SQLite pass runs on its own stored files (#397): it moves `var/storage` aside, runs on an empty one
  that is reset between its PHP and compiled runs with the database file, and gives the app's files back after it.
  A fresh SQLite file hands out the same ids every run, so a file stored by id crossed runs.

## 0.1.9 — 2026-12-04

### Fixed

- gate:23's SQLite pass starts the compiled run on the file the PHP run started on (#395). Every step went to the
  PHP site, then to the compiled site, so on a fresh SQLite file the compiled run read what the PHP run wrote and
  every page listing rows differed. The pass now copies the migrated file before the PHP run and puts it back
  before the compiled run, in the profiled pass too.

## 0.1.8 — 2026-12-04

### Added

- `AIC\Entity\Application\RequestRow` holds a row a request reads once, so a readonly Repository serving as a
  plugin (built once per request) reads it once for a layout and a page again (#393). The fixture's
  `LedgerLatest` plugin and `GET /ledger/once` show one select for two asks.

### Fixed

- The build writes each composite service a module exports once, in a generated `<M>Exports` whose methods take
  the roots the service reads; every module that takes it calls that method instead of repeating the
  construction, so gate:14 no longer finds clones in `build/generated/` when modules share repositories. A class
  bound to an exported interface and the factory of an exported product count; a long method builds its
  arguments in private helpers. The fixture's `ledger:notes-count` takes `note`'s exported `NoteRepository`
  (#392).

## 0.1.7 — 2026-12-03

### Changed

- **An app's gates install the compiler release `aic-v0.27.10-2`** (#391): the fork's string bitwise operators and
  constant-array merge carries, which #376's PBKDF2 and #378 need. Under `aic-v0.27.10-1` an app's site did not
  compile (`Pbkdf2PasswordHasher`: bitwise operators on strings).

### Changed

- **Services and Forms take values** (#387, epic #295). A controller reads the request once into
  `InputValues` (`RequestInputs::read()`) and hands values on; gate:8's `aic.kindContract` and `aic.kindShape`
  refuse a request, a response or `PageDocuments` in a module's `src/Service/` or `src/Form/`, a class that is
  not final readonly, more than 8 constructor parameters, and a Form taking `EntityStore`. `ListQueries`,
  `DetailParts::tab()` and `EnvelopeCodec::open()` read `InputValues`; `Authorizations::decide()` answers a
  consent post in one call; the page-action, list-page and detail-page makes write to the contract.
- **PBKDF2 rounds XOR as strings** (#376): with the compiler's string bitwise operators, SQLite's password
  hasher drops its 32-bit word loop; a hash takes about 0.9 s natively instead of 4.1 s, with the same key.
  `ProfileQueries::sql()` reads its constant arrays in one ternary again (#378).

### Added

- **Seeker item A10, plain kinds keep their contracts** (#390, closing epic #295). The seeker's checklist names
  what gate:8's #387 and #388 rules hold for a Service, Form, Repository, entity class, component and
  notification, and judges what no rule reads: a Form that persists, queues or sends (HIGH), a Service that
  reaches `EntityStore` itself, a Repository doing view or status work, a value method reading outside its own
  properties, and a plain class written by hand where a #389 make would have written it (MEDIUM). Advisory like
  every item.
- **Plain kind makes** (#389, epic #295): `bin/aic make:service`, `make:form`, `make:repository` and `make:value`
  write a final readonly class to the #387 and #388 contracts in `src/Service/`, `src/Form/`, `src/Repository/`
  and `src/Entity/` (a value's `--fields=<name>:<type>,…` of string, int, float or bool, `?` for nullable). A
  Form or Repository takes its suffix from the name; each records `code.made`, is listed by `make:catalog`, and
  joins gate:31 as its 40th to 43rd lines.
- **Plain kind contracts** (#388, epic #295): gate:8 holds a module's Repositories (`aic.repositoryShape`: what
  the constructor takes, what a public method answers, what it makes), entity classes (`aic.entityShape`: a
  definition or a value), theme components and layouts (`aic.componentShape`: data only) and notifications
  (`aic.notificationPlace`: built and sent in `src/Service/`). `AIC\Entity\Application\Transactions` runs a
  closure that answers a value (`value()`, committed; `dryRun()`, always rolled back). The Notification kind,
  which could never match, is gone; make:export's controller queues its job.
- **`QueryException::$constraintKind`** (#384): `ConstraintKind` names the constraint that refused a write
  (ForeignKey, Unique, Check, NotNull, Guard, None), from Postgres's SQLSTATE or SQLite's message.

### Fixed

- On SQLite a check on a numeric column compared as text (#386): `integer()` and `decimal()` render cast to INTEGER
  and NUMERIC. `/ledger/guards` had refused every entry at its insert there.

## 0.1.6 — 2026-12-01

### Fixed

- On SQLite, `secondsUntil()` rounds up as Postgres does (#381), so a rate limit's retry seconds read alike on both.
- `EntityJoins::type()` compiles in an app's native probe (#380): two plain assignments in place of a mixed-tuple
  destructure, which elephc typed as one union.

### Added

- **`postgresLooks` in `config/native-site.json`** (#379): spec paths or folder prefixes gate:23's SQLite pass leaves
  out, for kept looks that set up their rows in Postgres's SQL.
- **The profiler on SQLite** (#375). `ProfileQueries` holds each of the profiler's reads for Postgres (jsonb) and
  SQLite (json1's `json_extract()` and `json_each()`); `bootstrap/serve.php` no longer refuses `AIC_PROFILER` there,
  and gate:23's SQLite pass runs the profiled steps.

## 0.1.5 — 2026-11-30

### Added

- **gate:23 on SQLite** (#372). `config/native-site.json`'s `"sqlite": true` runs gate:23 a second time on a freshly
  migrated `.native-site/gate.sqlite` (`AIC_DB=sqlite`), skipping the profiled pass and the steps its `postgres`
  list names; AIC's fixture asks for it. The comparer masks the SQLite version, the notes list and its count. The
  fixture's steps no longer read rows only a long-lived database holds; a statement clears a stale PDF under its
  id. project/README.md names the SQLite path.

- **SQLite, the framework's systems** (#371). `SqlDialect::time()` (`TimeSql`) and `decimals()` (`DecimalSql`) in
  place of `now()` and `number()`; sessions, the queue, cache, rate limits, locks, broadcasts (polled on SQLite),
  notifications, schedules, OAuth, tokens and the MCP log write through them. `DatabasePasswordHasher` (bcrypt via
  pgcrypto on Postgres, `Pbkdf2PasswordHasher` on SQLite); the fixture binds it. On SQLite an identity key is
  `INTEGER PRIMARY KEY AUTOINCREMENT`, an identity added to a table rebuilds it as its key, times compare as
  instants, decimals total with their scale and bools group as `true`/`false`. The profiler refuses SQLite (#375).

- **SQLite, decimals compare as numbers** (#374). `SqlDialect::number()` and `Capability::ExactDecimals`: on a
  database keeping decimals as text, a Numeric field's conditions, order, report and `max()` go through `number()`.
  Postgres's SQL is unchanged.

- **SQLite, Schema's DDL** (#370). The migrator writes through a `Ddl` (`PostgresDdl` or `SqliteDdl`) with
  that database's expressions and defaults, picked by `Database::driver()`; every framework and fixture
  migration runs on an empty SQLite file. SQLite keeps integers as INTEGER, bools as BOOLEAN and the rest as
  TEXT; guards are triggers; a nulls-equal unique is an `ifnull()` unique index; `matches()` is `REGEXP`
  through a registered PCRE `regexp()`; an added foreign key or check rebuilds the table; a type change's
  `using` runs only where the table holds rows. A view a later migration drops is no longer created when both
  replay. `ColumnDdl`, `ClauseDdl` and `IndexDdl` (renamed from `PostgresClauseDdl`/`PostgresIndexDdl`) and
  the expression traits are shared by both databases.

- **SQLite, the connection and its dialect** (#369). `config/database.php` reads `AIC_DB` (`pgsql` by default,
  or `sqlite`) and `AIC_DB_PATH`; `DatabaseConfig` takes a `DatabaseDriver` and a path. `PdoDatabase` opens
  `Pdo\Sqlite` (foreign keys, WAL, a busy timeout, immediate transactions; `PdoConnections`) and answers
  `SqliteDialect`; `Row::bool()` reads SQLite's 0 and 1 and a float reads as text, as on Postgres.
  `listen()`/`notification()` refuse on SQLite. `SqlDialect` gains `dateText(column, DateText)` (in place of
  day, month and year text) and the status queries; `Capability::RowLocks` decides `FOR UPDATE OF`. Schema's
  DDL on SQLite is #370.

### Changed

- **The SQL dialect seam** (#368). The entity layer writes no Postgres-only SQL inline: `Database::dialect()`
  answers an `SqlDialect` (`PostgresDialect`, the only one), which writes the current time, bools, days, months,
  years and day differences, JSON paths and containment, similarity and likeness, case-insensitive matching and
  the audit's JSON object. Shared casts are `CAST(x AS type)`. `SqlDialect::supports(Capability)` names the
  optional forms, and a query needing one its database lacks is refused when it is built. `Comparison::Contains`
  and `Similar` are backed by `contains` and `similar`, not operators. A second database (#293) is a second
  dialect.

## 0.1.4 — 2026-11-30

### Added

- **Related values and the owner's column** (#362). `withColumns()` takes `RelatedValue(alias, relation,
  AggregateFunction, field, conditions)`: per row, how many related rows meet the conditions, or a related field's
  Sum, Minimum or Maximum over them. A relation's conditions take `OwnerCondition(field, comparison, ownerField)`,
  a related field against the owner row's own column, in a related value and in `withExisting()`/`withMissing()`.
  `Comparison::GreaterThan` joins. The fixture's `/notes/relations` reads red tags, later mentions and the latest one.

## 0.1.3 — 2026-11-30

### Added

- **Cut-offs in seconds** (#361). `ClockDates::secondsAgo(seconds)` gives the instant that many seconds before the
  clock's now as a Timestamp field takes it, for a window under a day (a typing mark, a send rate); `daysAgo()` is
  built on it.

### Fixed

- **The profiler names a gated route's kind** (#364). A route with a `needs:` is its controller's handler behind
  `PermissionGate` (#304), which the profiler did not see through: every such request was profiled as no route.
  `PermissionGate::handler()` gives the gated handler, and the profiler names its Page, Api or Stream.

## 0.1.2 — 2026-11-30

### Added

- **No SQL in modules** (#358). gate:8's `aic.moduleSql` refuses, under `modules/`, a call to `Database::fetchOne()`,
  `fetchAll()` or `execute()` (a first-class callable too) and to `Schema::view()` outside the migrations an app keeps
  as history; an app opts in by keeping `config/module-sql.php`, which lists them (AIC's root names
  `CreateStockDaysView`). `Schema::dropView()` drops a view. A report's `Grouping` takes a `Direction` and
  `report()` a limit, so the fixture's stock report reads its latest days from `stock_items` and a new migration
  drops `stock_days`. `ClockDates::daysAgo()` gives an instant some days back and `Comparison::LessThan` joins:
  `make:export` writes no view, and its repository holds an export's `created_at` against the clock.

- **Days between dates and filled buckets in reports** (#357). A report's grouping or aggregate takes
  `DaysBetween(field, CalendarDay)`, the whole days from a date field to a given day, bound as a value, so an age in days
  needs no `current_date` view. `ReportBuckets::fill()` lists every day, month or year of a range, filling the buckets
  the report found no rows for with given empty values, in PHP instead of a `generate_series` view. The fixture's stock
  report lists the last twelve months to the clock's today, with each month's average days in stock.

- **Typed aggregates: several per query, conditional, by date bucket** (#356). `EntityQuery::totals()->report()` takes
  `Grouping`s (a field, a joined field, or a Date or Timestamp field by `DateBucket::Day`, `Month` or `Year`) and named
  `Aggregate`s (`Count`, `Sum`, `Average` with a scale, `Minimum`, `Maximum`), each optionally over only the rows that
  meet its own conditions, and answers one row per group ordered by the groupings. Fields and types are checked before
  any SQL; values are bound. The fixture's stock report lists the stock by month: items, certified items, worth.

- **A clock for module code** (#355). `AIC\Clock\Application\SystemClock` implements PSR-20's
  `Psr\Clock\ClockInterface` over the system time in the runtime's default zone, and `ClockDates::today()` gives the date
  as a Date field takes it, so a module filters or counts by today through an entity query instead of a SQL view that
  reads `current_date`. The build wires `SystemClock` wherever a module's constructor asks for a `ClockInterface` and
  binds none of its own. ignibyte/aic-framework now requires `psr/clock`. The fixture's stock report says how many items
  arrived today.

- **A chat page over the socket server: WebSockets, part 3** (#32). `SocketConfig` takes `origins`, the other site
  origins whose pages may open a connection beside the upgrade's own host, and `url`, the `ws(s)://host[:port]` a page
  connects to; both are validated, and an HTML response's Content-Security-Policy adds `connect-src 'self' <url>` when
  the URL is set. The fixture reads them from `AIC_SOCKET_ORIGINS` and `AIC_SOCKET_URL`. The `chat` module's `/chat`
  renders the theme component `ChatRoom`, whose script joins the lobby over `/ws/chat` and lists what is said. gate:23
  sets both variables, starts the socket servers before the kept browser tests, and `tests/browser/chat.spec.ts` sends
  a line from one page and sees it on two, on the compiled site and the compiled socket server.

- **The compiled socket server, gate:23's socket conversations and make:socket: WebSockets, part 2** (#32).
  `bootstrap/socket.php` (shipped by ignibyte/aic-framework's scaffold) runs `socket:serve` from the console kernel,
  under PHP and compiled over the site's bundle as a second native program. gate:23 builds that program when
  `config/native-site.json` lists `sockets`, serves it beside `bin/aic socket:serve`, plays each conversation (the
  upgrade, then frames sent and read) on both and fails on a difference, on an upgrade status other than the one named,
  and on a declared socket no conversation opens. `bin/aic make:socket <module> <Class> <path>` writes a Socket that
  listens and publishes on one channel; gate:31 holds a 39th line. DDEV proxies `/ws/` to a `socket:serve` daemon and
  the Caddyfile routes `/ws/*`; deploy.md says how to run it. The server builds its select set by appending, since
  elephc's `stream_select()` empties an array still shared with another (#354). Part 3 is the chat page.

- **The Socket kind: WebSockets, part 1** (#32). A sixth entry kind, `AIC\Controller\Contracts\Socket`, answers each
  text message a connection sends with `SocketReply` (messages back and the broadcast channels the connection hears
  from then on) or `SocketClose`. A module routes it as a GET at a fixed path; the build wires it on the console side
  (`<M>Sockets`) and lists it in `build/surface.json`'s `sockets`. `bin/aic socket:serve` (`AIC\Socket`) holds the
  connections in one loop: it upgrades a request (a same-host `Origin`, the session's user, the route's `needs:`),
  speaks RFC 6455 frames with the protocol's close codes, and delivers #314's broadcasts to every connection on their
  channel. `AppConfig::$sockets` sets its address and caps. The fixture `chat` module's `/ws/chat` is a chat room
  (`join`, `say`, `who`, `bye`). The compiled server, gate:23's socket steps, `make:socket` and the proxy are part 2.

- **make:relation edits both entity definitions in place** (#328). A module's entity types now have one home the makes
  own, `src/Entity/<Module>Types.php`: make:entity (with `--fields` or `--existing`) writes it or adds the entity's
  public `<entity>()` and private `<entity>With(relations)` to it, keeping every other byte, and the made repository
  takes the class and reads its type there. make:relation adds the pivot's accessor and a `ManyToMany` on each side,
  with the imports, when both tables are in it, and prints the declarations with the reason only when one is not. An
  edit past PHPMD's 15 methods or 300 lines, or on a file that is not one class in a namespace, is refused with nothing
  written; a failed write restores each edited file (the manifest included) and removes only the files the make
  created, and `code.made` and the made ledger mark an edited file as not created. `modules/scaffold/` gains
  `ScaffoldTypes`.

- **OAuth refresh tokens, revocation, introspection, client registration and audience binding** (#352). A
  code-flow token answer now carries a `refresh_token` (30 days, `OAuthServer::$refreshSeconds`); `grant_type=refresh_token`
  answers a new pair and spends the old refresh token in one guarded update, and a spent one presented again revokes its
  whole family and answers `invalid_grant`. `POST /oauth/revoke` (RFC 7009) answers 200 for any token and revokes only
  the calling client's. `POST /oauth/introspect` (RFC 7662) answers a token's standing to a confidential client holding
  `oauth.introspect`. `POST /oauth/register` (RFC 7591) adds a client with a `dcr-` id when `OAuthServer::$registration`
  is `Scoped` (a bearer token holding `oauth.register`) or `Open`, within `registrationScopes`; `Off`, the default,
  answers 404. A `resource` (RFC 8707) at authorize, token or refresh binds a token to a path of the site, and a bound
  token is `invalid_token` outside it. `client:list` counts each client's live tokens, and the RFC 8414 metadata names
  the new endpoints, the refresh grant and the auth methods.

- **An HTML sanitizer that compiles natively** (#337). `AIC\Component\Application\HtmlSanitizer::sanitize()` turns
  HTML a visitor wrote into markup that is safe to send, inside the request, with the same bytes under PHP and the
  compiled site: AIC's own single-pass tokenizer, no DOM. An `HtmlPolicy` allow-list (prose by default) keeps the
  named elements and attributes; every other tag is dropped and its text kept, raw text elements' content, comments
  and doctypes are dropped, text and values are escaped again, and an `&` stays only for a reference a browser reads
  without a parse error (`HtmlReferences`). Links keep `http`, `https`, `mailto` and relative URLs, refuse a hidden
  scheme, and gain `rel="nofollow noopener"`. Start tags close what a browser would close (`HtmlNesting`) and every
  element is balanced, so the output parses cleanly. Only the sanitizer makes a `SanitizedHtml` (gate:8
  `aic.sanitizedHtml`). A component template now writes a `RawHtml` inline. The fixture: the theme's `Prose` and its
  `ProseBuilder`, which holds the first RawHtml grant, and the ledger's `/ledger/sanitize`, which gate:23 feeds
  hostile inputs.

- **The worker handoff: named queues and job state** (#336). The site queues work for an interpreted worker and
  reads what became of it. `aic_jobs` and `aic_failed_jobs` gain a `queue` column (`default` for the site's own jobs)
  and a failed record keeps its `job_id`, so a retry goes back to its queue under the same id.
  `PostgresQueue::dispatchTo(queue, job, values, delay)` answers the job's id, `reserve(queue)` takes one queue only,
  and `QueueRecords::state(id)` answers a `JobState` (Queued, Running, Failed, or Done once no record holds it).
  `bin/aic make:job <worker> <Class> --worker` writes a worker's job and, with the first, its runner
  `workers/<w>/bin/aic.php`, which loads the worker's own install and runs `queue:work` on the worker's queue through
  `WorkerKernel`. The build writes each worker's `src/Generated/<W>Jobs.php`, building every job from its
  constructor's types (`Database`, `PostgresQueue`, `PrivateFiles`; any other is refused). `JobInput` carries the
  job's id. Deptrac's `WorkerVendor` layer is open to workers alone, and gate:23's `"work": "<worker>"` step runs a
  worker between steps. The fixture: `workers/report/` makes a statement PDF with FPDF, and the `statement` module
  queues it, shows its state and sends the file.

- **Interpreted workers** (#335). A library with no native path that runs as queued work now has a place:
  `workers/<name>/`, a Composer project of its own (`app/worker-<name>`, PSR-4 `Worker\<Name>\` → `src/`) that installs
  in its folder and never compiles. `bin/aic make:worker <name>` writes its composer.json and README and prints the
  root's autoload-dev and PHPCS lines. Every static gate reads `workers/` as it reads `modules/`, skipping
  `workers/*/vendor/`, in AIC and in an app's stub configs; gate:1 normalizes each worker's composer.json and gate:0
  audits each worker's lock. Gates 2 to 4, 16, 21 and 23 do not read a worker. Deptrac's `Worker` layer may use the
  framework's seams and no other layer may use it; phpat refuses a worker class that is a Page, Api, Stream or Command.
  Every app gets `workers/README.md` from the framework's scaffold. The handoff that runs a worker's jobs is #336.

- **The MCP GET stream, list changes and progress over SSE** (#333). A module routes `GET /mcp` to a Stream that
  hands it to `AIC\Mcp\Application\McpStream`: Server-Sent Events of JSON-RPC notifications, held and capped like a
  broadcast stream (#314). At the start and at each keep-alive the stream checks what the caller may see and sends
  `notifications/tools/list_changed` (or resources, prompts) for each list that moved; each event id carries the
  caller's list prints, so a reconnect with `Last-Event-ID` hears what changed while it was away. `initialize` announces
  `listChanged: true`. A stepped tool (`steps(<Input>): int` and `step(<Input>, int): string` beside `call()`, marked
  `_meta["aic/progress"]` in `tools/list`) called with `_meta.progressToken` by a client accepting `text/event-stream`
  answers an event stream (`ApiEvents`, a new Api answer): one `notifications/progress` per step as it ends, then the
  reply. The steps run inside the call's transaction and savepoint, so dry runs, call ids and the audit hold, and a
  lost connection rolls the call back. Otherwise the answer stays JSON. The ledger fixture's `ledger.tally` and
  `GET /mcp`.

- **An MCP capability registry: dry runs, call ids and an audit** (#332). Every tool call now goes through
  `AIC\Mcp\Application\Capabilities`, which an MCP client's `tools/call` and an app's own assistant share.
  `Actor::within($ceiling, $client)` cuts the signed-in person's permissions to what an assistant is given.
  `#[ToolInfo(dryRun: true)]` declares a tool whose effects are all in the database: a dry call
  (`_meta["aic/dryRun"]`) runs it for real in a savepoint and rolls it back, and a tool without the flag refuses one.
  A call id (`_meta["aic/callId"]`) is applied once per caller: a repeat waits under an advisory lock and answers the
  first result byte for byte. Every call, replays included, is a row of `aic_mcp_calls`, committed with the tool's
  writes, and `bin/aic mcp:calls [<limit>]` lists the latest. A refusal answers `isError`, input that does not fit
  `-32602` and a failure `-32603`. A transaction begun inside an open one is now a savepoint. The ledger fixture's
  `/ledger/assistant` previews, splits and replays a split.

- **An OAuth 2 authorization server** (#331). With `AppConfig::$oauth` naming an issuer, AIC issues its own short-lived
  bearer tokens. The operator registers clients with `bin/aic client:add <id> <secret>|- <scope>... [--redirect=<uri>]...`
  (`client:list`, `client:revoke`). `POST /oauth/token` answers before the session: the client credentials grant for a
  confidential client, and the authorization code grant with PKCE S256 for an MCP client acting for a signed-in person,
  whose token holds only the scopes the client asked for, holds and the person's roles grant. Tokens and codes are
  opaque and kept as SHA-256; a token lasts an hour and is a bearer token on every route. `/.well-known/oauth-authorization-server`
  (RFC 8414) and `/.well-known/oauth-protected-resource` (RFC 9728) answer the metadata, and a visitor refused a
  permission need gets 401 with `resource_metadata` instead of 403. `AIC\OAuth\Application\Authorizations` checks an
  authorization request for a module's consent page and answers a `ClientRedirect`; the fixture's is the account module's
  `/oauth/authorize`. The form guard spares a JSON body, which a browser cannot send to another site without a
  preflight; the sign-in redirect keeps the query.

- **make:mcp-resource and make:mcp-prompt; MCP catalogs of any size** (#334). `bin/aic make:mcp-resource <module>
  <Class>Resource` writes a Markdown resource at `<module>://<name>` and `bin/aic make:mcp-prompt <module> <Class>Prompt`
  a prompt with one argument, each declaring its permission unless `--needs` names one; `make:catalog` lists them with
  `make:mcp-tool`. A module with many MCP entries now builds: the catalog writes one adapter per line, past seven entries
  `<Module>Mcp` holds six and chains to `<Module>McpPart2`, and an endpoint whose handler would pass PHPMD's coupling
  builds its server and entries in the module's `<Module>HandlerServices`, one call each. A services class that calls an
  earlier one taking the context now takes it too. The ledger fixture serves eight entries, two of them reading its rows;
  gate:31's 35th and 36th lines make a resource and a prompt.

- **Reference cycles in schema:import** (#349). When no table is left whose foreign keys all point at tables already
  placed, the importer defers one key that closes a cycle, a nullable one first, and goes on. The key is added by
  `$schema->alter(<table>)->references(…)` at the end of the migration of the later of its two tables, or goes back into
  its own table's create when its target was placed first after all. Each deferred key is a note; a cycle where no key
  may be null also says its tables take no row until one may. The module's migration count now reads the files that
  exist, so gate:31's replay counts what it has made so far. On the real 250-table dump the refusals fell from 34 to
  33, none of them a cycle; four keys are deferred, all nullable. gate:31's 34th line imports two fixture tables that
  reference each other.

- **The rest of a Laravel schema in schema:import** (#344). `Schema::expressions()` gains `Functions`: `trim`, `round`,
  `coalesce`, `countPresent` (`num_nonnulls`), `jsonKind`, `jsonLength`, `truth` (a condition as a value, so two
  compare) and `matches` (a regular expression). Both builders take `uniqueWithNulls()` (`UNIQUE NULLS NOT DISTINCT`)
  and `references()`, a foreign key over several columns, on an existing table too. schema:import reads all of them,
  `IS TRUE` and a named NOT NULL; translates `character(n)` to `string(n)` and `double precision` to `numeric(30, 15)`,
  with a note each; and leaves out a `COPY` block's rows and `setval`. On the real 250-table dump the refusals fell
  from 170 to 34: triggers, functions, a view, extension types, `inet`, expression indexes, `CASE`, and a reference
  cycle among 27 tables (#349). gate:31's 33rd line imports two fixture tables in these forms.

- **Queries over queries** (#329). `EntityQuery::derived()` makes a `DerivedQuery` over the query's rows: conditions, a
  case-insensitive search and order on any column the query reads, a window's rank, a JSON value and a similarity (as a
  number) included, with a page and a count. `Output` keeps and names its columns, or gives a fixed text.
  `unionAll()` and `unionDistinct()` join two whose columns have the same names, order and types, each side's own
  conditions, order and limit kept, and `withValuesOf()` keeps an entity query's rows whose field is among a derived
  query's values. A JSON path and a `Contains` document are bound directly again, as the compiled PDO sends them as text
  since the compiler's #330 carry. The ledger's `/ledger/categories` shows each form.

- **make:entity over an existing table** (#338). `bin/aic make:entity <module> <Class> <table> --existing` reads the
  table's columns from the module migration that creates it (the imported baseline or any other), without running
  it, and writes the entity, its repository and its list page, with no migration. Each column becomes its field: an
  integer foreign key a `Reference`, a uuid one a `Uuid`, a nullable column a nullable property, a not-null
  `created_at` set at insert. The key must be one `id`, an identity or a uuid key; a nullable boolean is refused, and
  a migration that alters the table later is named in a note. `make:entity --fields` writes what it wrote before.
  gate:31's 32nd line makes an entity over the imported `scaffold_loans`; gate:23 reaches `/scaffold-loans`.

- **Laravel-shaped schemas in schema:import** (#339). `types()->timestampTz(precision)` keeps 0 to 6 digits of the
  seconds' fraction (6, the default, still writes `timestamptz`, so no migration changes), and `Schema::defaults()`
  gives `now()` and `json()`, a checked jsonb literal. schema:import reads `timestamp(p) with time zone`, a default
  of `CURRENT_TIMESTAMP` or `now()` and a text cast to jsonb (`'[]'::jsonb`), and translates `timestamp without time
  zone` to `timestampTz()`, `json` to `jsonb()` and `smallint` to `integer()`, with a note per column. On a real
  250-table Laravel dump the import's refusals fell from 1,078 to 170, and from every table to 78; the rest is #344.
  gate:31's 22nd line imports a fixture table in these types.

- **OIDC id token signatures** (#343). A sign-in through a provider now checks the id token's signature before its
  claims: `CodeExchange::keys()` fetches the provider's JSON Web Key Set, and `IdTokenSignature` refuses `alg: none`
  and any algorithm the provider does not declare, takes the key the header's `kid` names, and verifies RS256 or
  ES256 with `openssl_verify`, natively as under PHP. `OidcProvider` takes `jwksUri` (required, after
  `tokenEndpoint`) and `algorithms` (default `['RS256']`): a breaking change for any config that names a provider.
  `PublicKeyDer` builds the key's PEM from its JWK components. The framework requires `ext-openssl`, and
  ignibyte/aic-gates pins elephc's `openssl-crypto` 3.6.4. gate:23's stub provider makes its keys per run, serves
  them at `/oidc/jwks` and signs its tokens; the browser test signs in with RS256 and ES256 and sees a tampered and an
  unsigned token refused.

- **make:detail-page** (#341). `bin/aic make:detail-page <module> <Name>DetailPage <table> <path>
  --fields=<name>:<type>,… [--tabs=<tab>:<field>+<field>,…] [--key=id] [--uuid]` writes three files: a GET Page at
  `<path>/{id:int}` (or `{id:uuid}`), a repository and a view. The page heads with the first field and shows the
  open tab's fields as terms and values; `?tab=` opens a tab, and a tab's link swaps only the tabs and the panel
  under Tessera. A key no row has answers 404. The made files hold constants only; the framework gains the atom
  `DescriptionList` (`DescriptionItem`) and `DetailRows` and `DetailParts`, which read the row and draw it, so a
  list page and a detail page over one table do not copy each other. The app theme and `make:theme`'s stylesheet
  style the list and, for the first time, `Tabs`. gate:31's 30th line makes `/scaffold/notes/{id}` over the note
  module's notes; gate:23 asks for each tab, a tab it does not know, a tab refreshed in place and a missing note.

- **make:list-page** (#324). `bin/aic make:list-page <module> <Name>ListPage <table> <path> --fields=<name>:<type>,…
  --filters=<field>,… [--sort=<field>,…] [--key=id] [--per-page=25]` writes six files: the GET Page, its query value
  and the reader that fills it from the query string, a repository, a row and a view. The view draws a `FilterBar`
  (a search box for a text filter, a select for a choice or boolean one, the sort kept as a hidden field), a `Table`
  whose sortable heads link `sort=<c>` and `sort=-<c>` and carry `aria-sort`, and a `Pager` that keeps the filters
  and the sort. Unknown or out-of-range values fall back to the defaults. The framework gains the atoms `FilterBar`
  (`FilterField`, `FilterOption`), `Pager` and `Table::$sorts` (`TableSort`, `TableSortOrder`), styled through
  `aic-*` classes by the app theme and `make:theme`'s stylesheet, and the helpers `ListQueries`, `ListParts` and
  `ListRows` (`ListSort`, `ListChoice`, `ListPlace`) that hold the generic logic. gate:31's 29th line makes
  `/scaffold/books`; gate:23 asks for it plain, filtered, sorted descending on page 2, and with unknown values.

- **make:export** (#323). `bin/aic make:export <module> <Name>Export <path> [--days=7] [--format=csv]` writes six
  files: a POST Page that stores an export and queues its job, then answers 303 to `<path>/<uuid>`; a Stream at
  `<path>/{id:uuid}` that answers 404 until the file is written, then the CSV through `PrivateFiles::download()`,
  and 404 again once the export is past its days; the job that writes the file; a prune job, scheduled daily at
  04:15, that deletes each expired export's file and then its row; a repository; and a migration with the table
  (uuid keys made by the database) and a view that decides expiry by the database's clock. Only `csv` is made;
  another format is refused with a pointer to an interpreted worker (#317). The make adds both routes, both jobs,
  the schedule and the migration, and prints the gate:23 steps and a note that a download link works for whoever
  holds it. gate:31's 28th line makes `/scaffold/exports`; gate:23 queues an export, finds it 404, runs the worker
  and downloads it.

- **make:page-action** (#322). `bin/aic make:page-action <module> <Name>Action --on=<path> [--region=content]`
  writes a POST Page at `<path>/<kebab name>` in `src/Controller/`, its step in `src/Service/` (the one call,
  returning a refusal reason or nothing) and its view in `src/Service/` (the region's form: an alert and the field
  marked invalid on a refusal, and the page answer). The action answers 303 to the page for a plain browser, the
  region in place (200) for a Tessera submit, and the form again (422) on a refusal, either way. `--on` must be a
  GET route some manifest declares already (`MakeRecipe::$routes`, checked by the planner). The make adds the
  route and prints where the page places the view and the gate:23 steps to add. gate:31's 27th line makes
  `/scaffold/scaffold-pin`; gate:23 posts it refused, done, and both again as a Tessera submit.

- **Signed webhooks and make:webhook** (#321). `AppConfig::$webhooks` maps a path to a `Webhook` (the signature
  header, the secret, `WebhookScheme::HmacSha256`). `WebhookSignatureMiddleware`, in the framework stack between
  the route errors and the session, answers 401 to a POST on a configured path unless the header is the
  HMAC-SHA256 of the raw body under the secret (hex, an optional `sha256=`); a blank secret refuses every
  delivery. A verified delivery is marked, and `FormGuardMiddleware` skips the CSRF check for it; a path the config
  does not name keeps the check, so an unconfigured webhook fails closed. `bin/aic make:webhook <module>
  <Name>Webhook <path> [--scheme=hmac-sha256]` writes a POST Api that queues `<name>-webhook` with the body and
  answers 202, the body's value in `src/Service/` and the job, adds the route and the job, and prints the
  config/app.php line. gate:31's 26th line makes `/scaffold/delivery`; gate:23 sends it unsigned, wrongly signed
  and signed under a fixture secret.

- **make:seed** (#320). `bin/aic make:seed <module> <Name>Seed <table> --unique=<field>
  --fields=<name>:<type>,…` writes a command `<name>:seed` in `src/Command/`, its rows a constant (one example row
  per field type), and its own repository in `src/Repository/`, whose `save()` upserts a row through
  `EntityStore::upsert()` matched by the unique field and stamps `created_at` on insert; a rerun updates the same
  rows. The command refuses any argument with its usage. `--fields` takes make:entity's types and `integer`. A new
  gate:8 rule, `aic.seedWrites`, refuses a `*Seed` command whose constructor takes anything from `AIC\Database\`
  or `AIC\Entity\`, so a seed writes only through repositories. gate:31's 25th line seeds `scaffold_shelves`.

- **make:enum, make:exception and make:interface** (#319). `bin/aic make:enum <module> <Name> --cases=a,b,…
  [--backed=string|int]` writes a pure or backed enum in `src/Enum/` (a case word such as `on_hold` becomes
  `OnHold`, backed by its word or by 1, 2, …); `make:exception <module> <Name>Exception
  [--extends=LogicException|InvalidArgumentException]` a final exception over `RuntimeException` or the named SPL
  root in `src/Exception/`; `make:interface <module> <Name>` an empty interface in `src/Contracts/`. All three go
  through the make run, edit no manifest, are listed by `make:catalog`, and are gate:31's 22nd to 24th lines.

- **Baseline migrations from a schema dump** (#318). `bin/aic schema:import <dump.sql> --module=<m>` reads a
  `pg_dump --schema-only` and writes one `Create<Table>Table` migration per table in Schema's builders, in
  foreign-key order with consecutive versions, and the manifest's `->migration()` calls, through the make run
  (the guard, `code.made`, `.aic/made.jsonl`). It reads the column types Schema has, identity, serial and uuid
  keys, literal defaults, stored generated columns, enum-like checks as `choice()`, checks, primary and unique
  keys, single-column foreign keys and btree, partial, brin, hash, gist and gin indexes; every expression
  becomes `Schema::expressions()` calls. Anything Schema cannot state (functions, triggers, views, other
  types, `ON UPDATE`, expression indexes, a foreign key to a table nothing creates, a cycle, a migration too
  big for one class) is listed one a line and nothing is written; no SQL is copied through. `--tables`
  imports part of a dump, `--dry-run` previews. gate:31's 21st make line imports a committed fixture dump
  (`gates/fixtures/schema-import.sql`) into `scaffold`; the made migrations apply and dump back to the same
  tables.
- **An MCP server on the Api kind** (#316). `AIC\Mcp` answers MCP 2025-06-18's JSON-RPC from one POST
  route a module owns: `initialize`, `ping`, the tool, resource and prompt lists and calls, `202` with no
  body for a notification (`ApiAccepted`), and the JSON-RPC errors. A tool is a readonly class in a
  module's `src/Mcp/` (a new kind folder) marked `#[ToolInfo]`, with `call(<Input>[, Actor]): <Output>`
  on readonly value classes; the build reads them and writes each tool's input and output JSON schemas,
  an adapter that checks and decodes the arguments, the output's JSON, and the module's
  `App\Generated\<Module>Mcp` catalog. Resources (`#[ResourceInfo]`) and prompts (`#[PromptInfo]`) are
  written the same way. Access is the route's `needs:` (a bearer token's scope) and each entry's own
  permission; a caller sees and calls only what it may. The build refuses a misnamed or duplicate
  entry, an undeclared permission and a type no schema states. `bin/aic make:mcp-tool` is gate:31's
  20th make line; the fixture serves `ledger.split`, a resource and a prompt at `/mcp`, and gate:23
  steps send JSON bodies (`json:` in a step's form).
- **Component scripts that mount again after a Tessera patch** (#315). AIC pins Tessera 0.4.6, whose
  `data-mount="URL"` imports a module script only on a page whose markup names it, calls its
  `mount(element, data)` with the element's `data-mount-data` JSON on load and on every element a patch
  brings, mounts it again when the data changes, keeps what it drew through a morph, and calls its cleanup
  and `unmount(element)` before the element goes. A theme component names its script in its template by
  its public path (`/assets/themes/<theme>/<path>.js`); the build refuses one that names no script in the
  theme's `assets/`. `bin/aic make:component <Class> --script` writes the class (a title and a JSON
  `data` string), the template and `assets/components/<kebab>.js`; gate:31 runs it and a page showing it
  as its 18th and 19th lines. The fixture's `/ledger/meter` draws a meter that way.

- **Real-time push to SSE streams over Postgres LISTEN/NOTIFY** (#314). `AIC\Broadcast`:
  `Broadcaster::publish(Channel, data)`, from a controller or a Job, writes the event to `aic_broadcasts`
  and notifies the Postgres channel `aic_broadcasts` in one statement (joining an open transaction); a
  Stream controller answers `Broadcasts::stream(Channel, BroadcastEvents, request)`, which sends each
  event after `Last-Event-ID`, keeps the connection alive while idle, and ends it as a reconnect after
  `holdSeconds`, naming the last id, so a stream frees its worker often and misses nothing. At most
  `streams` (7 by default) are open across the site, held by session advisory locks; one more is told to
  come back after `refusedRetryMs`. Who may read a channel is its route's `needs:`.
  `Database::listen()` and `notification()` sit on a `Pdo\Pgsql` connection; `ServerEvent` takes
  `retry:` and an id on a comment. The fixture's `/ledger/feed` shows each post on every open page.
  **Fixed:** #313's emitter warned on every php-fpm response ("http_response_code() after header");
  the status now goes once, after the headers. **For apps:** the framework requires `ext-pdo_pgsql`.

- **Bearer tokens for the Api kind, and sign-in through an OpenID Connect provider** (#313). A
  server-to-server caller sends `Authorization: Bearer <token>`: `bin/aic token:add <name> <token>
  <scope>...` keeps the token's SHA-256 and its scopes in `aic_api_tokens` (`token:list`,
  `token:revoke`). Scopes are permissions, so a route's `needs:` is met by a user's role or a token's
  scope; `signed-in` never by a token. A bearer request is judged by its token alone: it skips the
  CSRF check and the sign-in redirect, an unknown token answers 401 `invalid_token` and a short scope
  403 `insufficient_scope` (RFC 6750). `AppConfig::$oidc` names OpenID Connect providers;
  `OidcSignIn` runs the authorization code flow with PKCE through the app's PSR-18 client and checks
  the id token's issuer, audience, expiry and nonce (the signature waits on #325), and
  `Authenticator::signInAs()` signs the identity in. **For apps:** a request carrying a bearer header
  no longer reads the session's user. An OAuth token endpoint follows in #331.

- **Query forms: window columns, JSON, text search, trees and subqueries** (#311). `EntityQuery::withColumns()`
  adds computed columns: a `Window` (row number, rank or dense rank within a partition), a `JsonValue`
  (a Json field's text at a path) and a `Similarity` (trigram likeness to a value). `Comparison` gains
  `Contains` (a JSON document), `EqualsIgnoringCase` and `Similar`. `withValuesIn()` filters by another
  table's values, and `EntityTrees` walks a self-referencing tree down or up with each row's depth.
  Unions, named CTEs and conditions on computed columns follow in #329.

- **Cache, locks and rate limits on Postgres** (#312). `AIC\Cache` needs no Redis: `PostgresCache` keeps
  text values by key until they expire (`get`, `put`, `forget`, `remember`, an atomic `increment`),
  `PostgresLocks` takes advisory locks for a transaction or around a closure (`around`, `tryAround`),
  and `RateLimiter` counts a client's hits in a window that opens at its first hit.
  `RateLimitMiddleware` answers 429 with `Retry-After` past the `RateLimits` a module's factory gives.
  Both tables are unlogged (`TableBuilder::unlogged()`, new). `bin/aic cache:prune` and the job
  `aic-cache-prune` remove what expired; `bin/aic rate:reset <name>` clears a limit.

- **State machines on entities, and `make:state`** (#308). An `EntityType` takes a `StateMachine`: a
  Choice field, its states (the first where every insert starts) and named `Transition`s, each with an
  optional permission. Nothing writes the field directly: `EntityTransitions::apply(type, key,
  transition, actor)` checks the actor's permission and moves the row in one UPDATE that holds the
  edge, recorded as `transitioned` in the audit trail; a refused or illegal edge throws
  `TransitionRefusedException` and writes nothing. Schema gains `types()->defaulted(type, term)`.
  `bin/aic make:state` writes the enum, the transitions class and the migration. **For apps:**
  `upsert()` refuses a type with a state machine.

- **Entity lifecycle: events with listener jobs, an audit trail and soft deletes** (#309). An `EntityType`
  takes a `Lifecycle`: audited, a soft-delete field, and `Listener`s that name a job. Every write to an
  observed type records its event (created, updated, deleted, restored, purged) in the write's
  transaction, joining the caller's when one is open: a row in the framework's append-only
  `aic_entity_audit` (who, from `EntityStore::withActor()`; what, as jsonb; when), read with
  `AuditTrail::history()`, and each listener's job queued. A soft-deleting type's delete stamps its
  field and every read sees live rows only, unless `withDeleted()`; `changes()->restore()` and `purge()`
  bring a row back or delete it for good. The database gains `inTransaction()`. **For apps:**
  `upsert()` refuses an observed type, and a soft-delete field is never written directly.

- **Schema declarations: checks, partial and method indexes, generated columns, database guards**
  (#310). `Schema::expressions()` gives typed terms and predicates, so a migration declares
  `check(name, predicate)`, `indexWhere`, `uniqueWhere` and `indexUsing(columns, IndexMethod)` (hash,
  GIN, GiST, BRIN, trigram, JSON paths) on either builder, and `types()->generated(type, term)` for a
  stored generated column, all without SQL. `Schema::appendOnly(table)` and `finalOnce(table, columns)`
  generate triggers that refuse every update, delete and truncate, or any change to a value once set
  (SQLSTATE 23001). gate:8's `aic.schemaExpression` keeps a module from building a term from raw SQL.
  The fixture's new `ledger` module shows each guard refusing at `/ledger/guards` on gate:23.
  `TableBuilder` and `TableAlteration` now extend `TableConstraints`, whose methods return `static`.

- **Entity relations: has-many, has-one, many-to-many, polymorphic** (#306). An `EntityType`
  declares `Relation`s; a query counts (`withCount`), sums (`withSum`) and filters by related rows
  (`withExisting`, `withMissing`, with conditions on the target), each a correlated subquery, and
  `EntityStore::related()` loads a page's related rows in one query per relation as `RelatedRows`,
  a many-to-many's pivot fields as `pivot_<field>`. `bin/aic make:relation` writes a pivot table's
  migration and prints both sides' declarations (editing them in place is #328). The note fixture's
  `/notes/relations` holds every kind on gate:23.

- **Entity keys and field types: uuid, json, choice and timestamps** (#307). An `EntityType` may be
  keyed by uuid (`keyType: FieldType::Uuid`, `EntityStore::insertUuid()`, `update`/`delete` by
  `int|string`), and fields gain `Uuid`, `Json`, `Choice` (a closed list, checked by the database)
  and `Timestamp`. Values stay strings, checked by type in `AIC\Entity\Domain\FieldFormats`;
  `Row::dateTime()` reads a timestamp as a `DateTimeImmutable`. Schema gains `types()->uuid()`,
  `uuidKey()`, `jsonb()` and `choice(list)`, added with `TableBuilder::column()`. `make:entity` takes
  `--key=uuid` and the types `uuid`, `json`, `timestamp` and `choice(a|b)`. **Stricter for apps:**
  a `Date` value must be `YYYY-MM-DD` and a `Numeric` a plain decimal; `delete()` on a key of the
  wrong type answers not found.

- **Outbound HTTP: a PSR-18 client over curl, with a pool** (#305). `AIC\HttpClient`:
  `CurlClient` sends one request, `CurlPool` many at once over `curl_multi` (named requests, a time
  limit each, one failure leaving the rest), and `RetryingClient` retries a network failure or a
  listed status with backoff, only when a module wraps a client in it. Any status is a response;
  redirects are not followed. `AppConfig::$upstreams` names each upstream API with its URL and token.
  Module constructors take `ClientInterface`, `RequestPool`, the PSR-17 request and stream factories
  and `Upstreams` as roots on both sides. The profiler records each call (an Outbound tab), and
  `bin/aic make:client <module> <Name>` writes a typed client and its reply value. curl 8.21 (with
  OpenSSL) joins the native pins. gate:23 serves a stub upstream (`AIC_UPSTREAM_STUB`) beside the
  two sites. `AIC\Http\Domain\Request` and `RequestFactory` are new. **For generated wiring:**
  `HandlerContext`'s `bootedAt()`, `root()`, `schedules()` and `protectedPrefixes()` moved behind
  `roots()`; rebuild (`composer run build`).

- **Authorization: permissions, roles and policies** (#304). `AIC\Access`: a module declares
  `->permission('notes.delete-pinned', '…')`; a route says `needs: '<permission>'` or
  `needs: 'signed-in'`, checked before its controller (403 otherwise); roles live in Postgres
  (`aic_role_permissions`, `aic_user_roles`), changed by `bin/aic role:grant|role:revoke|role:assign|role:unassign`.
  A module's `Policy` in `src/Policy/` answers a `Decision` per action, `(Actor): Decision` or
  `(Actor, Subject): Decision` (gate:8, `aic.policyShape`); a controller asks it through `Actors`.
  `bin/aic make:policy <module> <Entity>` writes one with its permission. `build/surface.json` gives
  each route's need and each module's permissions. gate:23's script may hold `console` lines run
  after the gate user is made. **Breaking for apps:** the build now refuses a route under a
  protected prefix that does not say what it needs; add `needs: 'signed-in'` to keep its behaviour.

- **The made ledger: which files a scaffold made, committed** (#302). Every make in an open run
  appends a row per created file to `.aic/made.jsonl` (path, kind, the scaffold folder's sha256,
  the content hash, the run), and `code.made` now carries the kind, the scaffold and which files
  were created. The guard walls `.aic/`; a `made` row at code, check and complete holds a ledger
  that is not its base followed by this run's rows. The opt-in house rule `scaffold-only` asks that
  every `.php` and `.phtml` file a run adds under `modules/` or `themes/` has a row.
  `bin/aic code:coverage --made` reports files, made and unchanged per module and theme.
  `workflow:probe` gains `15-made`.

- **gate:33, app scaffolds** (#300). Every kind under `scaffolds/`, the app's and the workflow
  package's, passes a census: it loads, its `from()` names a kind, every file in its folder is
  named, every placeholder is filled. Each census rule must fire on a planted fixture first, so an
  empty census never passes. Then each kind is made with its probe values in a copy of the project
  and judged there by the gates that read module code (6 to 16, 21, 24 to 27, 32); a kind that
  passed is cached by its folder's hash. An app runs it: 30 gates.

- **The scaffold run: a new kind only with the operator's approval** (#299). When no kind fits,
  the agent asks, and the operator approves one by answering `scaffold <kind>`. In that run only,
  `bin/aic make:scaffold <kind> --from=<kind>` writes `scaffolds/<kind>/` from an app or AIC kind
  (renamed) or a built-in's templates (with a starting manifest). The guard walls `scaffolds/` at
  every lever but the approved folders, and a `scaffolds` row at code, check and complete holds
  any other change against the record complete writes (`var/workflow/scaffolds.json`).
  `workflow:probe` gains `14-scaffold`. Plan grounding now names the nearest folder that exists
  when a created file's folder is new.

- **AIC's own kinds and the built-in templates on the scaffold format** (#301). Every built-in make
  writes its text from a `*.tpl` file in the workflow package's `scaffolds/<kind>/`, filled by
  #298's engine; what a make computes (entity fields, migration versions, a page's component and
  layout, the manifest edits) stays PHP. The bytes the makes write are unchanged. A folder there
  with a manifest is one of AIC's kinds, found by `make` and `make:catalog` beside the app's, so an
  app scaffold moves into AIC by a folder copy; an app kind of the same name is refused.

- **App scaffolds: an app makes its own make kinds** (#298). A folder `scaffolds/<kind>/` holds
  `<kind>.scaffold.php`, which returns an `AIC\Workflow\Domain\Scaffold\ScaffoldManifest` (a
  description, `notFor` lines, typed arguments, files, manifest edits and probe values), beside
  `*.tpl` templates that hold only `{placeholder|filter}` text, with no loops or conditions.
  `bin/aic make <kind> <module> <Name> [--<arg>=…]` checks the whole scaffold, fills it and writes
  through the run the built-in makes use, so collisions, the guard's wall, the rollback and
  `code.made` are the same; the same line always gives the same bytes. `bin/aic make:catalog
  [--json]` lists every built-in and app kind. AIC's root carries `scaffolds/poller/` as the
  fixture, and gate:26 admits `scaffolds/` in an app's shell.

### Changed

- **A new app pins Tessera 0.4.6** (#360), as AIC does since #315: the framework's `config/app.php` starter had kept
  0.4.3, which has no `data-mount` for a component script (`make:component --script`).

- **An app's gates install the compiler release `aic-v0.27.10-1`** (#360): `gates/native/elephc-release` pins
  elephc 0.27.10 on upstream `f355c379ef` with the fork's carries (#359), which AIC's gate:21 and gate:23 passed with
  before the pin moved.

- **AIC compiles with the elephc fork synced to upstream `f355c379ef`** (#359): upstream's chopper parser, split test
  crates and reworked guards, with the fork's carries re-ported, plus two new carries. A loop that may set an int, float,
  bool or string local to null keeps its entry value (#292, upstream PR 2560), and a DateTime takes the zone its
  string gives, an offset or `Z` (#350). ignibyte/aic-gates pins native recipe 10 for pcre2.

- **Release splits push with a GitHub App token** (#289). `.github/workflows/split.yml` mints a token per run from the
  GitHub App installed on the five package repositories (`AIC_SPLIT_APP_CLIENT_ID`, `AIC_SPLIT_APP_KEY`), limited to
  their contents for the length of the job, instead of the `AIC_SPLIT_TOKEN` secret that was never set. Run by hand,
  the workflow pushes with `--dry-run` to prove the token on every repository.

- **The socket server's select set is a copy of the listener again** (#354). The compiler fork now separates a
  descriptor set still shared with another variable before `stream_select()` compacts it, so `SocketServer::readable()`
  starts from `$read = $listener` instead of appending the listener's socket to an empty array.

- **Enums, exceptions and interfaces have their own folders** (#319). gate:26 and the surface's kinds table now
  know three more kinds: an enum (`UnitEnum`) belongs in a module's `src/Enum/`, an exception (`Throwable`) in
  `src/Exception/`, an interface in `src/Contracts/`, and a plain class in none of them. **Breaking for apps:** an
  enum, exception or interface kept in `Entity/`, `Service/` or another plain folder now fails gate:26, whose
  message names the folder to move it to. `make:state` writes its enum in `src/Enum/`. AIC's fixture modules moved
  their four.

- **Where a library that does not compile goes** (#317). The Constitution's §3 and `framework/docs/native.md`
  state the rule for a PHP library with no native path (the fork has no ZipArchive, SimpleXML, XMLReader or full
  DOM, and no asymmetric OpenSSL): anything a request waits on stays native, through a bridge in the compiler fork
  or AIC's own PHP, and queued work such as making a PDF, a spreadsheet or a word-processor file runs in an
  interpreted worker, a Composer project of its own under `workers/<name>/` whose Jobs alone use the library,
  outside the native and require allow-list gates and under every other gate. No gate changed; the worker itself
  is not built yet.

### Fixed

- **Totals on a soft-deleting type with no condition** (#348). `values()`, `countBy()`, `sumBy()` and `averageBy()`
  joined their not-null test with ` AND ` only when the caller had added a condition, but the live scope of a
  soft-deleting type (#309) is a WHERE of its own, so such a query sent two WHEREs and failed. The test now joins to
  whatever WHERE the conditions wrote. GET /ledger/accounts/round-trip reads both with no condition while its account
  is deleted and after the restore.

- **05-timeout waits for a killed worker to finish dying** (#345). The probe scenario read the owned workers once, right
  after `LocalProcess::run()` returned. SIGKILL is asynchronous: a killed task closes its pipes, which ends the runner's
  drain, before it becomes a zombie, so on a busy box it was still runnable and read as a survivor, and a full sweep
  failed a step. `lifecycle.php` now polls until no owned worker is live, for at most 1.5 s (the workers sleep 8 s, so
  one no signal reached still fails), keeps the first read beside the settled one, and takes a process that exits
  during the read as gone.

- **gate:23's three ports are distinct** (#340). The stub upstream and the two sites each asked the
  kernel for a free port and closed the socket before the next ask, so two of them could get the
  same port: in one probe sweep the stub took the native site's port and every native step answered
  the stub's 404. The three sockets now stay open until all three ports are read.

## 0.1.1 — 2026-11-06

### Fixed

- **`composer create-project` works from a release archive** (#287). GitHub and Packagist serve
  `ignibyte/aic-project` as a zip, so the new app had no `.git` when its packages installed, and
  captainhook/hook-installer stopped create-project with "git directory not found". The template
  now runs `git init` in `post-root-package-install`, before anything installs, and the README
  drops its separate `git init` and second `composer install`. `ignibyte/aic-scaffold`'s plugin
  runs at priority 10, ahead of the hook installer, so the `captainhook.json` that `aic-gate init`
  writes exists when the installer looks for it: the first install already installs the hooks.
  0.1.0's rehearsal served the packages from local git, which Composer clones, so the app had a
  `.git` and the defect stayed hidden; the release check now serves each split as a zip.

## 0.1.0 — 2026-11-06

The first release. AIC is a PHP 8.5 framework for server-rendered sites, built for coding
agents to write apps in under strict gates. The whole app also compiles to a native binary with
AIC's fork of elephc.

What it holds:

- **Five packages**, all `ignibyte/aic-*`: `aic-framework` (the runtime), `aic-gates` (33
  gates; an app runs 29), `aic-workflow` (the gated agent workflow, dev-only), `aic-scaffold`
  (the Composer plugin that writes an app's root files) and `aic-project`, the template
  `composer create-project ignibyte/aic-project my-app` copies.
- **The app shape**: modules with manifests, five entry kinds (Page, Api, Stream, Command,
  Job), wiring generated at build time, a theme that owns every line of markup, Postgres 17
  through `AIC\Database`, `AIC\Entity` and migrations, sessions, forms with CSRF, auth, a job
  queue, schedules, notifications, stored files, and Tessera for the browser side.
- **Two runtimes held to one answer**: plain PHP for production, and the compiled site, which
  gate:21 and gate:23 compare with PHP class by class and request by request. `aic-gate tools`
  installs the pinned compiler release on Linux x86_64.

What it does not have yet: WebSockets (#32). The compiled runtime is experimental; run PHP in
production ([framework/docs/deploy.md](framework/docs/deploy.md)). Compiler releases are built for
Linux x86_64 only; elsewhere the fork builds from source.


### Added

- **`aic-gate tools` installs the compiler** (#281): in an app it downloads the fork release that
  `gates/native/elephc-release` pins (from Ignibyte/aic_compiler, or `AIC_ELEPHC_MIRROR`), refuses
  a tarball whose SHA-256 differs, unpacks it once per host under `~/.cache/aic-elephc/`, checks
  `elephc --version` and links `tools/elephc`. gate:21, gate:23 and `aic-gate serve` look for
  `ELEPHC_BIN`, then `tools/elephc`, then `PATH`, and their not-found line names the tools step;
  `aic-gate init` ignores `/tools/elephc`. The fork gains `aic-release.yml`, which builds and
  publishes the Linux x86_64 tarball on an `aic-v<version>-<n>` tag. The gates pin the first,
  `aic-v0.27.7-1` (#282).
- **`composer create-project ignibyte/aic-project` gives a working app** (#280): the template in
  `project/` holds an app's `composer.json`, a `site` module (a home page, `/health`, `db:ping`),
  the `app` theme, `config/native-site.json`, DDEV's config and a README that walks from install
  to a compiled site and the agent workflow. The other root files come from their owners on
  install. A created app builds, migrates an empty database and passes `29 passed, 0 deferred`
  before and after `workflow:init`. `bin/split-packages.sh` splits it as the fifth package, and
  the scaffold package gains its LICENSE.
- **`ignibyte/aic-scaffold` writes an app's root files** (#279): a Composer plugin in `scaffold/`
  that, on every install and update, writes the files installed `ignibyte/aic-*` packages declare
  in `extra.aic-scaffold`, by mode (`replace` when the source changes, `add-once` when missing,
  `append` for lines the file lacks), then runs each package's engine. The framework declares
  `public/index.php`, `bootstrap/serve.php` and `bin/aic`, five `config/*.php` starters and its
  `.gitignore` lines, from `framework/scaffold/`; the gates declare `aic-gate init`. The root's
  `extra.aic-scaffold` opts a file or an engine out with `false` or points a file at its own copy.
  A file claimed twice, an unknown mode or key, a missing source or a path leaving the root stops
  the install before anything is written. gate:2 admits `composer-plugin-api` for the plugin's
  manifest and gate:3 backs it with Composer's namespace; `bin/split-packages.sh` splits it.

### Changed

- **The gate tools are pinned like the PHP ones** (#282): `aic-gate tools` installs semgrep
  1.156.0 into a virtualenv per host and shellcheck 0.11.0 from its release binary, the versions
  AIC's gates run, both reached from `tools/`, which gates 15 and 18 now search first. It needs no
  `pip --user` (current Debian and Ubuntu refuse it) and no `sudo`. `aic-gate init` ignores
  `/tools/` whole. project/README.md names what the tools step needs: `xz`, Python's `venv`,
  Node.js and npm.

- **The gates pin their tools exactly** (#280): the 21 tools that read or rewrite code are pinned
  in `ignibyte/aic-gates` to the versions AIC runs, so an app no longer resolves newer releases
  that judge differently (Rector 2.8.4 failed generated code that 2.7.0 passes). The packages now
  require each other at `^0.1`, which a stable app resolves to the tagged release.

- **The packages are `ignibyte/aic-framework`, `ignibyte/aic-gates` and `ignibyte/aic-workflow`**
  (#278): every require, path repository, built path (`vendor/ignibyte/aic-*`) and gate pattern
  follows the new names. `bin/split-packages.sh` splits each package directory with `git subtree`,
  and `.github/workflows/split.yml` pushes the splits to their read-only repositories on each `v*`
  tag. Each package has a README, keywords, support links and a `0.1.x-dev` branch alias. An app
  renames its requires and runs `composer update 'ignibyte/aic-*'`.

### Fixed

- **gate:18 fails without shellcheck** (#282): outside CI a missing binary printed "skipping"
  and passed. A created app's first gate run in a clean container counted it as a pass.

- **`workflow:init` installs into an app whose package is under `vendor/`** (#280): it called any
  copy of `ignibyte/aic-workflow` inside the project its own source and refused, so every install
  from Packagist would have been refused. Only a copy outside the vendor-dir counts now.
- **`aic-gate init` ignores `.deptrac.cache`** (#280), as it did every other tool cache; gate:26
  refused the untracked cache in a new app.
- **gate:26 reads `project/` as an app's tree** (#280): its classes are placed by the same rules
  as the root's modules and themes, relative to the folder.

- **`workflow:init` retires a guard hook the pack no longer ships** (#284): the merge into
  `.claude/settings.json` (and `.codex/hooks.json`) added and replaced the guard's hooks but kept
  one the pack had dropped, so an app installed before #169 still ran `returned` on `PostToolUse`,
  and after the package rename that hook named a guard path that no longer exists and failed
  closed. A guard hook whose event and verb the pack does not ship is removed now, with a group or
  event it leaves empty; other hooks are untouched, and the install line counts it as retired.
- **The coverage catalog counts for nothing** (#273): #272 left `config/coverage.php` out of the
  Tessera names, but its `::class` names are code-index edges, so the catalog still used every
  contract, response and atom. No edge, method or text of the file counts now.
- **A comment is no use of a Tessera name** (#272): `code:coverage` counted a name in any text of
  an app's PHP files, so a docblock that mentioned `@get` was a use, and an app's own coverage
  catalog would have used every name. PHP files and templates are read without their comments, and
  `config/coverage.php`, the catalog, is not read for Tessera names.
- **The coverage report knows all of Tessera's vocabulary** (#271): `code:coverage` left out the
  actions (`@get` to `@delete`), the runtime (`start`, `signals`, `visit`, `intercept`, `stop`),
  `data-ref` and the `tessera-start` and `tessera-debug` metas. They are rows of the vocabulary
  table now, a theme's scripts are read too, and a runtime member counts only in a script.
- **The rendered check takes an XML Api answer** (#270): the workflow's check phase held every Api
  route to `application/json`, so an `XmlResponse` (#233) failed it. An Api route now passes with
  JSON or XML, and a route that answers neither is told both.
- **gate:23 names the compiler's error** (#264): a site that does not compile printed the first 12
  lines of the compiler's output, and elephc prints its warnings first, so with a dozen warnings the
  error never showed. The error lines now come first, then at most 12 warnings and a count of the
  rest.
- **A handlers part declares only the services locals it reads** (#261): a part's shared services
  were counted transitively, so a part whose handlers take only a later services class's services
  still made the first one, an unused local five gates refuse (Lotline's storefront). A part now
  takes the outermost shared service on each path.
- **An anchor-scoped signal patch lands** (#260): a fragment answer wrote a `SignalPatch` scoped
  `@NAME` as `data-scope="@NAME"`, which Tessera refuses, since a fragment answer names a path. It now
  writes the path the request named with that anchor, and leaves the patch out when the request named
  none.
- **gate:10 reads no stale metrics** (#256): PHPMD runs with a fresh home of its own each time, so
  PDepend's cache (`$HOME/.pdepend`, outside the project) can no longer replay another tree's metrics:
  Lotline's gate:10 had judged methods by their first drafts and hidden a real class length. A cold
  run costs about three seconds.
- **Handler parts share their services** (#257): a module whose handlers split into parts builds
  each service two of its controllers take, and that is built from another service, once in a
  generated `<M>HandlerServices` (split again past PHPMD's coupling of 15), and each part calls it.
  Two parts no longer open with the same statements, which gate:14 reported as clones in Lotline.

### Added

- **An Api answer can carry an ETag and answer 304** (#269): `JsonResponse` and `XmlResponse` take
  the request as an optional third argument. Given it, a 200 to a GET or HEAD carries a strong ETag of
  the body's SHA-256 and `private, no-cache`, and an `If-None-Match` that matches it (the weak
  comparison, `*` included) gets 304 with no body. Without it an answer is as before, `private,
  no-store` with no validator. The fixture's `/stock.xml` and `/health` opt in.
- **One reading of a request's Tessera headers** (#268): `AIC\Tessera\Application\TesseraRequests::read()`
  gives a request's `TesseraRequest`. The page handler, the protocol middleware, `TesseraProps` and
  the profiler read through it instead of four copies of the same call, and an app asks it what a
  request refreshes without copying the headers.
- **The operator amends a frozen spec row** (#267): `bin/aic workflow:amend "<row>" "<new row>"
  "<reason>"`, from a terminal only, swaps one line of the open run's frozen spec in the freeze and in
  the spec, refuses anything that is not one frozen row for another, and logs `spec.amended`. A
  planning slip such as a wrong entry-point status no longer costs a reset. The guard walls it from
  the agent's shell; sweep scenario 13-amend holds it.
- **A page kept as a private file** (#265): `AIC\Storage\Application\PageFiles::put(key,
  PageDocument)` renders a page in the theme's layout through the response writer and keeps the
  document in `PrivateFiles`, for a Stream to send. A command or job may ask for `PageDocuments`
  and `PageFiles`: the console now has the theme (`ConsoleWiring::presentation()`) and, from
  `bin/aic`, the app's config (`ConsoleKernel`'s optional last argument). The fixture's `/jobs`
  keeps a page and `/kept-page` serves it. An app runs `composer run build` after moving to this
  AIC: `ConsoleWiring` declares `presentation()`, and until the build regenerates `ConsoleModules`,
  `bin/aic` fails to load.

- **The queue as typed records** (#262): `AIC\Queue\Application\QueueRecords` lists the queue
  (`QueuedJob`, with a `QueueState` of waiting, running or retrying, its attempts and its due time)
  and the failed record (`FailedJob`, with its reason), newest first, so an app shows them without
  SQL of its own. `PostgresQueue::discard()` drops a failed job. `queue:failed` and the fixture's
  `/jobs` read through the records, which replace `PostgresQueue::waiting()` and `failed()`. The
  fixture's page discards a failed job, and its demo job gains `mode=broken`, failed on the first
  attempt.

- **A stream pauses while the page is hidden** (#259): `EventStream::pausedWhileHidden()` answers a
  stream with `Tessera-Stream-Pause: hidden`, so Tessera closes its connection while the page is
  hidden and resumes it with `Last-Event-ID` when visible. Off by default; the fixture's `/events`
  opts in.
- **Tessera 0.4.3** (#255): Back to a nested region's entry lands it, a `data-on:dragstart` drag
  starts in Firefox, and a keyboard focus prefetches as a hover does. Only `config/app.php` moved.
- **Prefetchable pages** (#254): `PageDocument::prefetchable()` answers a page `private, no-cache`
  instead of `private, no-store`, so Tessera uses a hover prefetch of it. The fixture's stock page opts
  in and the home page's Stock link prefetches on hover; a kept look counts one request for hover and
  click.
- **Signal patches on a page's answer** (#253): `PageDocument::withSignalPatch(SignalPatch)` adds a
  signal patch, which a Tessera fragment answer writes after its templates (`data-scope`,
  `data-only-if-missing`, protocol 5.3); a full document carries none. The fixture's refused greeting
  patches `greetingProblem` and, only if missing, `greetingFirstProblem`, and refuses a name over 40
  characters; a kept look holds both.
- **Steps name assets; Tessera 0.4.2** (#251): a gate:23 step's path or form may name a published
  asset as `{asset:<name>}` (its `build/assets.json` name), resolved to its alias path, so a Tessera
  pin bump no longer changes step lines. AIC pins Tessera 0.4.2, whose #41 lands every fragment
  after a removal in one answer, and `tests/browser/tessera.spec.ts` holds a two-removal answer in
  the browser.
- **A look runs the queue worker** (#225): gate:23 and `aic-gate browser` hand each browser test
  `AIC_PHP` with the sites' database settings, so a look runs `bin/aic queue:work` itself and sees
  a job's effect on either site; `tests/browser/jobs.spec.ts` does. `systems.md` states that a job
  queued inside `EntityStore::transaction()` commits or rolls back with the write: the queue writes
  through the request's one connection. Split from #201.

- **Theme page scripts** (#239): a theme's `assets/*.page.js` loads on every page after the pinned
  Tessera script, deferred, in path order, by its fingerprinted URL with `data-track`
  (`TrackedAssets`' new `scripts`), so a changed script forces Tessera's full load. Any other
  script stays published and unselected. The fixture's `theme.page.js` marks the document;
  `tests/browser/theme-script.spec.ts` holds it, a changed copy included. Found by Lotline run 26,
  whose layouts loaded `helpers.js` by its alias, untracked.

- **A Tessera answer removes a gone component** (#247): a refresh, submission or action whose
  component path the page no longer renders gets `<template data-target="…" data-mode="remove">`,
  Tessera protocol 2's removal, instead of the whole document; a visit's missing target still
  answers the document. A bulk delete's rows now leave the page. gate:23 holds a gone target and a
  kept-plus-gone pair. Found by Lotline run 29.

- **Guard fields as an atom** (#246): `AIC\Component\Domain\GuardFields` renders the CSRF field and
  the honeypot. `Form` takes one in place of its token string, from `FormTokens::guard()`; its
  markup is unchanged. A theme component that writes its own `<form>` for Tessera attributes places
  the atom inside instead of copying the inputs. **Breaking:** `new Form(…, $token)` becomes
  `new Form(…, $formTokens->guard($request))`. Found by Lotline runs 29 and 30, whose copies had
  drifted (the lead card's lacked the honeypot).

- **Table columns that end-align** (#240): `Table` takes an optional `list<TableAlign>` (`Start`,
  `End`), one per column by position. An end column's `<th>` and every `<td>` carry
  `aic-align-end`, which the theme styles; a start column writes nothing, so existing tables are
  byte-identical. The profiler's number columns use it. Found by Lotline run 26, whose payment
  table was hand-written for its money columns.

- **PUT, PATCH and DELETE routes** (#242): `RouteMethod` gains `Put`, `Patch` and `Delete`, the
  router and `RouteCollector` take them, the build wires them, and `build/surface.json` and
  `route:list` show them. Tessera's `@put`, `@patch` and `@delete` reach a module's Page or Api; the
  form guard already checked their CSRF. The fixture's `PUT /notes/{id}` updates a note, held by
  gate:23. Found by Lotline run 28 (inline edit).

- **A sign-in hands back the user** (#238): `Authenticator::login()` answers a `SignedInUser` (the
  id and the `profile` fields the app's `UserProvider` read beside the hash) or null, instead of a
  bool, so an app reads the user once per sign-in. `UserCredentials` gains the optional `profile`.
  Found by Lotline run 25, whose sign-in read the member twice.

- **XML Api answers** (#233): `AIC\Controller\Domain\XmlResponse` answers an `XmlDocument`, a
  typed tree of `XmlElement`s and `XmlAttribute`s, as `application/xml; charset=utf-8`. Names and
  characters are checked when the values are made and text is escaped when written, natively,
  without libxml2. gate:32 refuses XML written as text under `modules/`. The fixture's `/stock.xml`
  serves the stock list as a feed. The docs say an Api answers JSON or XML; SOAP stays out.

- **`bin/aic code:coverage`** (#232): every framework surface an app can use (the `Contracts`
  interfaces, the kinds' responses, the `ModuleManifest`, Schema and `EntityQuery` methods, the
  catalog atoms and a Tessera vocabulary table in `framework/docs/tessera.md`) with the app files
  that use each, or `unused`; `--missing` and `--json`. The code index now keeps each method's
  declared return class and records calls on typed receivers as `chains` edges (schema version 3),
  so a fluent chain such as `(new ModuleManifest('x'))->route(…)->job(…)` counts each method.

- **gate:23 profiled** (#234): `config/native-site.json` may name `profiled` steps. gate:23 runs
  them in a second pass with `AIC_PROFILER=1` on both sites and fails when the compiled site
  records a different profile than PHP (handler, kind, status, Tessera headers, field names, SQL in
  order, templates). The profiler's kept browser test, `tests/browser/profiler.spec.ts`, runs in
  that pass: the list filtered in place, a visit's Tessera and Timeline tabs, the toolbar's live row
  and the outline.

- **The profiler's toolbar** (#231): with the profiler on, every whole page carries a toolbar at
  its foot, in any theme. It shows the page's own figures and lists this browser's exchanges live
  over a Tessera stream (`/_profiler/stream`). Each element a response patches is outlined, with a
  box to turn the outline off. The render observer offers the toolbar and Tessera's debug meta, and
  `Renderer::document()` places them. AIC pins Tessera 0.4.0.

- **The profiler's pages** (#230): with the profiler on, `/_profiler` lists the kept requests
  (filtered by path and kind in place, polled) and `/_profiler/{id}` shows one in tabs: Request,
  Timeline, Database, Templates and Tessera, the last with the headers both ways, the answer's size
  against the whole page and its markup. They are answered before the app like `/assets/`, in the
  framework's own layout and stylesheet, so they need no route, session or theme. Six generic atoms
  join the catalog (`Table`, `Tabs`, `Timeline`, `CodeBlock`, `Stack`, `FilterForm`). A profile now
  also keeps the route's kind, a hashed browser key, header and field names, and a fragment's
  markup with its CSRF token redacted.
- **The README shows the repository's layout**: a tree of the folders and templates, and what each
  part is for, with one page traced from route to template.

- **The profiler's core** (#229): with `AIC_PROFILER=1` (`config/profiler.php`), every dynamic
  request is kept in `aic_profiles` (the newest 500) and named in `X-AIC-Profile`: its handler, its
  middleware/handler/render times, each statement's SQL (never its values), each template rendered
  and its Tessera request and answer headers. Three observer seams carry it, none set by default:
  `RequestObserver` (Kernel), `RouteObserver` (Routing) and `RenderObserver` (Component). The
  compiled site records the same profiles. Two semgrep rules keep it wired only in
  `bootstrap/serve.php` and away from bound values. `framework/docs/profiler.md` describes it.

- **Migrations apply in version order** (#228): `Migrator` sorts every module's migrations by version
  and refuses two with one version, so a fresh database migrates whatever the modules' order (Lotline
  stopped at a foreign key to a later module's table). gate:26's R7 refuses a migration that names a
  table in a foreign key or SQL before the version that creates it, or whose version is not a literal.

- **FrankenPHP, and a page on running an app** (#222): `deploy/frankenphp/` holds a Caddyfile and a
  PHP 8.5 container that serve the app in classic mode with no change to it, and gate:26 admits
  `deploy/`. `framework/docs/deploy.md` names PHP (php-fpm or FrankenPHP) as the production runtime,
  the compiled one as experimental, and what every deploy sets. The README opens for readers new
  to AIC.

- **`Rows`, a typed list of database rows** (#201): `Database::fetchAll()` and `EntityQuery::rows()`
  answer it, so a loop's `$row` is a `Row` in the compiled site and a row's `string()` is never
  confused with another class's; array functions read `all()`, an index `first()`.
- **No client file name or media type reaches a write** (#199): gate:13's taint pass follows
  `client_upload` from the upload getters, through a Psalm stub in aic/gates, into every framework
  write an app calls; the fixture's upload message no longer shows the client's file name.

### Fixed

- **gate:23 no longer masks a small id on one side** (#217): each site's captured record id was
  rewritten after any `-` or `=` in every body, so with id 1 or 8 (a fresh table) `utf-8`,
  `initial-scale=1` and `tabindex="-1"` read differently on one side and every page of a run
  differed; Lotline's evidence showed the same with id 500 in the Tessera script. `CapturedIds`
  now aligns the two answers: a number after `-`/`=` may differ only where each side has one of its
  own ids, every other byte equal.

- **Theme assets in a subfolder build** (#249): `modules.md` said nested paths under a theme's
  `assets/` were supported, but a catalog name allowed one slash, so `assets/images/mark.svg`
  failed the build ("A public asset needs an owner/name identifier"). A name is now its owner, then
  its path below it (`theme_app/images/mark.svg`). The fixture keeps a nested asset, served in
  gate:23. Found by #239.

- **A module routes up to its 15 controllers** (#243): the build wrote a module's routes as one
  class, so past 13 controllers it refused ("the generated InventoryRoutes would depend on 16
  classes"). The routes now split into parts (`<M>RoutesPart2` and on) as its handlers do, and
  `ModuleRoutes` calls each in order. Found by Lotline run 28, and in #233.
- **`workflow:ask` takes no flag** (#241): `workflow:ask --help` had recorded "--help" as the
  run's one open question, which only the operator could clear. A first word that is a flag now asks
  nothing: `--help` prints the usage, any other flag exits 2. Found by Lotline run 27.
- **The profiler redacts a form's CSRF field** (#237): a kept fragment body redacted the
  `tessera-csrf-token` meta but kept each form's hidden `aic_csrf` value, the same token. Both read
  `redacted` now (found by Lotline run 25).
- **gate:23 masks only bodies that differ** (#236): two byte-identical bodies are never a
  difference. A pass's captured-id mask had rewritten `=500` inside one site's copy of the pinned
  Tessera script (found by Lotline run 25).
- **gate:23 says how two bodies differ** (#217): both sizes, the byte where they part and an escaped
  excerpt of each side, so a difference seen once names its cause.
- **Run 19's follow-ups** (#207). `Inbox::newerThan()` takes a limit and answers the newest after an
  id; the session middleware only touches a session the request left unchanged, through the new
  `SessionStore::touch()`, so a read-only request or stream cannot overwrite another's write; and
  `PageRedirect` refuses a location that is not a path on this site.
- **The compiler is the elephc fork synced with upstream past 0.27.6, with new carries** (#216);
  `aic/gates` pins native recipe 7. A call on a narrowed value releases its arguments (#205), a
  literal holds a call on an untyped loop element (#69) and a preg call reads a loop's key or
  value (#75), so `PageHandler`, `Blocks` and `TesseraRelease` drop their workarounds.
- **gate:23 normalises a captured id after `=` too** (#215), as a stream cursor in a query writes it
  (`?after=12`).

- **Run 23's three** (#214). `aic-build` passes `ConsoleKernel` the project root, so a job that
  takes `PrivateFiles` builds. A generated facade writes each part's exceptions as their nearest PHP
  ancestor, so a block built from tagged plugins keeps the facade under PHPMD's coupling. gate:23
  normalises a captured record's id after a `-` and minute-precision times.

- **`EntityTotals::sumBy()` on an Integer field** (#211). An integer sum is a bigint, which PDO
  hands back as an int, so reading it as text answered 500. Grouped totals now come back as text and
  are ordered by the number itself; `/stock/days` shows units by certification, an Integer sum.

- **gate:23 serves the compiled site with room for open streams** (#206). gate:23 and
  `aic-gate serve` start it with 2 workers of 8 handlers: an open event stream holds a handler until
  its connection ends, a left page's included, and four slots starved a poll beside two live pages.

- **The compiled site no longer keeps a page's blocks alive** (#205). `PageHandler` passes the
  document to a method typed `PageDocument` again: natively, a call on the narrowed answer never
  released its argument, so a block holding a database-backed service kept one Postgres connection
  per request open.

### Added

- **File storage, public and private** (#213). `AIC\Storage`: `PublicFiles` and `PrivateFiles`
  under `<root>/var/storage/`, written atomically, reached from any page, block, command or job's
  constructor. The framework serves public files at `/files/<key>` before any session, validated,
  with `nosniff` and a `sandbox` policy, inline only for images, PDF and plain text; a private file
  is sent only by a module's own Stream. `UploadCheck::kind()` answers an upload's kind and
  extension; `bin/aic` passes `ConsoleKernel` the app's root. The fixture keeps its accepted upload
  in both stores.

- **gate:23's `{location}`** (#212). A step's path may name `{location}`, the path and query of
  the last Location a step was answered with, for a redirect that names its record in the query;
  `{note}` stays a path that later steps extend.

- **A gate:23 step runs an app command** (#210). `"console": "<command> <args>"` runs the app's
  `bin/aic` before the step on each pass, so an app starts what a pass depends on afresh; both
  passes still share one database. `Inbox::forget()` deletes a user's kept notifications, and the
  fixture's `notifications:forget` uses it.

- **Exports** (#209). `CsvDocument` writes a table as RFC 4180 CSV and guards a field a
  spreadsheet would run as a formula; `EntityTotals::averageBy()` averages a field by group, rounded
  in SQL; a gate:23 step with `"work": true` runs the app's queue worker first, so an export's
  download is reachable. The fixture downloads its stock as `/stock.csv` and shows the average price
  on `/stock/days`.

- **Background work an app can run** (#208). `JobRetry` takes the attempts it allows (three by
  default); the notify job answers a mail server that is down with a delayed retry and fails with the
  reason on its fifth attempt; `bin/aic queue:failed` lists failed jobs with their ids and
  `bin/aic queue:retry <id>` queues one again; `bin/aic schedule:run` takes a UTC minute.

- **A stream patch targets an anchor; Tessera 0.3.1** (#204). `TesseraEvents` accepts `@NAME` as a
  patch's target and a signal patch's scope, which Tessera 0.3.1 (Tessera #35) resolves on the live
  page, so a live part nested in a template is patched without spelling its positional path.

- **Blocks take services** (#203). A block's constructor asks for services as a controller's does;
  the build wires them into `<M>Blocks` and `ModuleBlocks`, and the handler context is built in two
  steps so the services have their roots. The plugin provider registers plugins only.

- **A notification inbox, resumable streams, a step that reads events** (#202). A notification
  carries the site path it is about; `Inbox` reads a user's kept notifications (unread count, pages,
  one by id, those newer than an id) and marks them read. `TesseraEvents::reconnect()` ends a
  connection without closing its stream, so a live part bounds each connection and Tessera resumes
  from `Last-Event-ID`. A gate:23 step on an open stream reads `events` and hangs up.

- **A step captures a link; aggregates count their exceptions** (#200). A gate:23 step's optional
  `capture` path prefix keeps the first link under it as `{note}`, so a record no Location names is
  reached through its list. The build sizes each generated aggregate's parts net of the exception
  types its members declare, so a ninth module with a route no longer breaks it.

- **The compiled site's heap fits the body cap** (#198). gate:23 and `aic-gate serve` build the site
  with a `--heap-size` of 64 MiB plus four times `AppConfig::$maxBodyBytes`, so an upload the cap
  admits reaches the app instead of exhausting elephc's 8 MB default heap.

- **A page answers 403** (#197). `PageDocument` takes 403 for a signed-in user who may not do
  what was asked, so a role check refuses in the app's look instead of failing with 500.

- **Uploads end to end** (#196). WebP is an upload kind. A `FileDownload` takes the request and
  answers with an ETag and Last-Modified, 304 or 412 for a condition, and the whole file for a stale
  `If-Range`. `AppConfig::$maxBodyBytes` caps a request body: a larger one answers 413 before the
  session, on PHP and the compiled site alike, and gate:23 and `aic-gate serve` start both servers to
  let the cap through. The docs now state gate:23's multipart steps.

- **An unchanged poll answers 204** (#193). A component seals a version in its props;
  `TesseraProps::unchanged()` tells a refresh of that component alone with the same version, and
  `PageUnchanged` answers `204`, which Tessera leaves alone. The fixture's stock list polls and
  seals its version.

- **Props by anchor; Tessera protocol 2** (#194). Tessera 0.3.0 is pinned: a target entry ends
  with its component's anchor, `TesseraProps::forTarget()` and `unchanged()` take `@NAME`, and a
  keyed component carries its props inside a template too. The fixture's stock list sits in a
  keyed theme `Panel` and still swaps, polls and keeps its limit by `@stock-list`.

- **A gate refuses a positional Tessera path** (#195). gate:15 refuses `content/c0`-style paths
  (a `cN` or `Name.N` segment) in modules, themes and browser tests: anchor the component and target
  `@NAME`. A root `.semgrepignore` stub lets semgrep's rules reach `tests/browser/`.

- **Parts built from their sources** (#192). A module service implementing `ComponentSource`
  builds a part when the render pass renders it, carried by `SourcedComponent`; a Tessera refresh of
  one part reads only that part's data. The fixture's stock list and totals are sources, and the
  list carries its latest line.

- **Every table owned by one module** (#185, #186). A table belongs to the module whose migration
  creates it; gate:26 refuses an entity type, alteration or view over another module's table, an
  uncreated one or a computed name, and gate:9 keeps module code off `AIC\Database`'s raw
  `Database`. `DatabaseStatus` answers the health and status reads; the account module's users
  run on the entity API.

- **Entity reports** (#191). A migration creates a view with `Schema::view()`; a read-only entity type
  reads it like a table and refuses writes. `totals()` gains `countBy()` and `sumBy()`. The fixture's
  `/stock/days` reads the `stock_days` view, and the tags page counts each tag.

- **Entity joins** (#190). A `Reference` field names the entity type whose key it holds, and
  `EntityQuery::with()` joins through it, inner or left, its columns read back as `prefix_column`
  and its fields named `prefix.field` in conditions, search, order and totals. The fixture's note
  tags page lists each tag with its note's title through a join.

- **Tessera targets by anchor** (#188). A `KeyedComponent` may carry an anchor, printed as
  `data-t-anchor`; a link, form or poll targets it as `@NAME` and Tessera sends the component's
  path, so module code never spells one. A page holds each anchor once. gate:23 steps may target
  `@NAME`. The fixture's stock list is anchored `stock-list`.

- **The entity API covers an app's record and list queries** (#184). `EntityQuery` takes
  comparisons, in-lists, null tests, any-of groups and an escaped case-insensitive search, pages
  with `offset()`, locks with `forUpdate()`, and answers `first()`, `totals()` (count, sum, max,
  distinct values) and `changes()` (update or delete by query). `EntityStore` adds
  `insertIfAbsent()`, `upsert()` on a unique field and `transaction()`. Fields may be Integer,
  UpdatedAt and nullable; `Row` reads nullable values. The fixture's stock page searches, filters
  by price and SKU, pages and saves over a SKU, and `bin/aic stock:sample` adds samples if absent.

- **A page names its own title** (#182). `PageDocuments::page()` and `content()` take an optional
  title; the document and its Tessera fragments are titled `<title> · <app name>`, the app's name
  alone without one. The fixture's stock page is `Stock · AIC nextgen`.

- **Tessera's full system in the gates** (#173). gate:23 compares the `Tessera-*`, `Vary` and
  `Cache-Control` headers natively as well as the body. Every HTML response carries a strict
  `Content-Security-Policy` (`ResponseBuilder::POLICY`). AIC keeps `tests/browser/tessera.spec.ts`:
  region swaps with back and forward, a refused form answered in place, a submit's redirect, the
  streamed ticks and the plain form with JavaScript off, failing on any console error.
- **Browser tests** (#174). Front-end work is looked at with Playwright 1.62.1, and the tests the
  bot or a person keeps guard against regressions. gate:23 runs every kept `tests/browser/` test
  on the compiled site, signed in as the gate's user; `vendor/bin/aic-gate browser
  [--base-url=<url>] [<spec>…]` runs tests against any site with aic/gates' one config. `init`
  writes `package.json` and `package-lock.json` (Playwright pinned) and ignores `/node_modules/`;
  `tools` runs `npm ci` and installs Chromium; gate:30 holds both stubs. The workflow's plan
  refuses a front-end File Manifest without `browser_testable: Yes` and a look per Browser Check
  item; check runs the looks itself instead of counting browser tool calls; complete needs each
  look kept or dropped. AIC keeps `tests/browser/home.spec.ts`. Installed apps rerun
  `vendor/bin/aic-gate init` and `bin/aic workflow:init --force`.
- **gate:23 reaches every GET route** (#171). A GET route in `build/surface.json` that no step of
  `config/native-site.json` reaches fails the gate with an `UNREACHED` line naming the pattern and
  its handler. A step reaches a route when it is a GET expecting a status below 400 and the path it
  was sent to, `{note}` filled and the query dropped, matches as the router matches it. An unreadable
  surface fails the gate too. The HTML lint's lines now name the path a step was sent to.
- **An HTML lint** (#170). gate:25 holds each template's markup to no inline style (`style`,
  `<style>`) and no inline script (`on*`, `javascript:` URLs, a `<script>` with no `src` or with a
  body), no echo in a tag or attribute name, double-quoted values, one space between attributes and
  none around `=` or before `>`, and to its line rules (no tab, CR or trailing whitespace, indents in
  steps of 4, no two blank lines, no blank last line). gate:23 holds every HTML answer the PHP site
  gives its steps to the inline rules, one use of each `id`, an `alt` on every `<img>`, and no error
  from PHP's HTML5 parser on a full document. The fixture's ticks template now writes its JSON
  attribute in double quotes. `aic/gates` requires `ext-dom` and `ext-libxml`.

### Fixed

- **The compiled site keeps no database connection per request** (#61). Two elephc carries: objects
  only a reference cycle keeps alive are destructed at shutdown (fork c8eda1c0b), and a method
  result boxed for a narrowed receiver owns its object (fork dbbf60c08). Before them, the page and
  everything it held, a source's repository and its connection included, outlived each request
  until a pooled handler ran out of descriptors. `PageHandler`'s interim typed helper and its
  native.md rule are gone.

- **gate:23 says why a browser test failed** (#181). Under each `BROWSER` line it keeps the first 20
  lines Playwright printed for that test (the error, expected and received values, the call log and
  the source line), so `workflow:logs gate:23` answers without a rerun.

- **Tessera 0.1.1** (#180). `config/app.php` pins it with its sums: a patched component no longer
  resets the fields beside it (Tessera #32; Lotline's inventory filters lost their values).

- **A nested Tessera target renders whole** (#179). An aimed render pass (a target path of more
  than one segment) rendered the target but none of its descendants, so a fragment for a nested
  component came back empty and Tessera patched the content away. gate:23 could not see it: PHP and
  the compiled site dropped the children alike. AIC's kept `tessera.spec.ts` now holds a fragment
  to the whole document's markup for its target. Found by Lotline run 9's agent.
- **gate:23 compares an app's created records** (#178). The PHP and compiled sites create their
  own record against one database, with different ids, and gate:23 normalised ids only under
  AIC's `/notes/`. A path a step captures now reads as `<captured>` in its site's answers, so an
  app's created-record URLs and links compare equal; Lotline had addressed vehicles by VIN to get
  around it.
- **Sign-in no longer tells which logins exist by its timing** (#177). `Authenticator::login()`
  answered an unknown login without running bcrypt (about 0.01 s on DDEV) and a known one with a
  wrong password after it (about 0.17 s). An unknown login is now checked against a decoy hash at the
  same cost. Found by Lotline run 3's seeker.
- **A Page declared 3xx passes the rendered check** (#176). The check held every Page to
  `text/html`, but the framework writes every redirect as plain text, so a route declared 303
  (a signed-out `/app`) could never pass. A declared redirect is now held to its status and a
  `Location`. Found by Lotline run 3's agent, who asked rather than working around it.
- **`init` writes the Playwright stubs** (#175). #174 put `package.json` and `package-lock.json` in
  aic/gates' stubs but not in `SuiteStubs::NAMES`, so `vendor/bin/aic-gate init` skipped them in an
  app and gate:30 did not hold them there.

- **A restarted run plans on its spec** (#172). Plan's grounding judges the File Manifest against
  the run's base commit, as the code phase judges the change, instead of the working tree. After
  `workflow:reset` with the earlier run's work kept, a create row whose file is already on disk and a
  delete row whose file is already gone no longer block plan, and the operator no longer stashes the
  tree. A file gone from the tree counts as looked up by its area or folder. New probe scenario
  `11-restart`; `02-composition` expects gate:23 beside composition (#171).

- **A background seeker counts** (#169). The Claude pack records an `aic-seeker`'s return on
  `SubagentStop` (its type and last message) instead of `PostToolUse` `Agent`, which an interactive
  Claude Code session fires at a background launch with no text, so `workflow:seeker-report` refused
  every ledger. The probe's seeker step sends the interactive sequence. Installed apps rerun
  `bin/aic workflow:init --force`.

### Changed

- **Tessera protocol 1** (#189). A component is marked by `data-t-c` (and `data-t-props`) on its one
  root element instead of comment markers, and block markers are gone. gate:25 refuses a component
  or atom template without exactly one root element; the build writes the marks into it. AIC speaks
  `Tessera-Protocol: 1` and pins Tessera 0.2.0. The fixture theme's five multi-root templates are
  wrapped.

- **A page must name its title** (#187). `PageDocuments::content()` and `page()` take the title
  third, required and never empty, before the optional layout:
  `content([...], 200, 'Stock', ThemeLayoutName::Focus)`. Every fixture page names one, and
  make:page and make:entity write it.

- **Themes show templates; the build writes only into `build/`** (#167, Chad 2026-10-26). A theme's
  `components/<Name>/` and `layouts/` hold only `.phtml` templates; its PHP moves to `src/`
  (`src/Components/<Name>/` for each component and its value classes, `src/Layouts/` for `Page.php`
  and named page data), with PSR-4 and PHPCS roots to match. A template folder or a class folder
  alone, or a `.php` among the templates, is refused. A theme may hold `frontend/`, the sources of a
  front-end build, as a Drupal theme does; #163's root `frontend/` shell entry is gone.
  `generated/` is `build/generated/` and `public/assets/` is `build/assets/`, which AIC's asset
  handler serves at `/assets/`; `public/` holds only `index.php`. The build, gates 21, 24, 25, 26
  and 31, the makes, the code index, the stubs, the workflow pack and the docs follow.

### Added

- **Lotline's theming, complete** (#128, in Ignibyte/aic-demo). Slice 2 adds the rest of old Lotline's look as
  typed theme components (forms, filters, tables, badges, cards, notices, pagination, tiles, panels, charts, the
  signed-in menu, the icons) on a `/theme` style guide with sample data; chart geometry is computed by theme
  builders. Two native gaps found and filed as compiler carries: #164 and #165.
- **`bin/aic make:entity`** (#123). `make:entity <module> <Class> <table> --fields=<name>:<type>,…`
  writes a reachable table slice: the entity (a property per field and its row as one line), its
  repository (the newest rows, read with a limit), its create-table migration and a list page at
  the table's path showing the newest 50 rows as a heading and paragraphs. Types are `text`,
  `numeric`, `date` and `boolean`. One manifest edit routes the page and runs the migration. Each
  generated body names its entity, so two made entities pass phpcpd together. gate:31 runs a
  twelfth line (`ScaffoldTask`), and gate:23 checks `/scaffold-tasks`.

### Fixed

- **An app's front-end build sources have a place** (#163). gate:26's App shell admits
  `frontend/*`: a theme built with Tailwind keeps its `package.json`, lockfile and input CSS there,
  never published, and commits the output into the theme's `assets/`. Found porting Lotline's
  theme (#128); `framework/docs/modules.md` documents it.
- **A `url(` inside a CSS string is not a reference** (#161). The build refused daisyUI's
  stylesheet because its `data:` noise texture holds an SVG `url(%23a)`; the check now reads
  comments and quoted strings whole, and still refuses a relative top-level `url()`.
- **The stock page reads only the rows it shows** (#159). `/stock` loaded every stock row, and the
  rows gate:23 adds on each run grew the table until the compiled site ran out of heap (3,093 rows
  answered 500). An entity query now takes `orderByDescending()` and `limit()`, the stock
  repository reads the newest `StockList::MOST` (50) items, and the page is the same. With 5,367
  rows planted, DDEV and the compiled site answer `/stock` and gate:23 passes.

### Changed

- **Templates run as templates; every template is `.phtml`** (#155, epic #151). No PHP class
  holds markup. `composer run build` writes an escaped copy of each template, every echo through
  `$renderPass->text()`, `child()`, `region()` or `inline()`: an app's under
  `generated/templates/`, the atoms' beside their lookups. Each generated lookup method opens the
  render pass's buffer, requires its template by a literal path and closes it. Tessera's framing
  (the region element, the child markers, the fragment answer) is framework templates in
  `framework/templates/tessera/`, rendered through typed frames, and `RendersMarkup` is gone.
  Authored layouts, components, atoms and make output are `.phtml` (`html.phtml`,
  `page.phtml`, `page--<name>.phtml`); `.tpl.php` and `App\Generated\Templates\` are gone.
  PHPStan's dead-code check reads the templates through `TemplateUsageProvider`, and gate:21
  compiles each lookup with the templates it requires, which needs the fork's #152. Output is
  unchanged: a 53-route crawl is byte for byte the same.
- **The makes write named layouts** (#157, epic #151). `bin/aic make:layout <name>` writes a page
  layout into the theme: page data with the content region only and `page--<name>.tpl.php`, whose
  document falls back to `html.tpl.php`. `make:page … --layout=<name>` passes the layout's
  `ThemeLayoutName` case and refuses a layout the theme does not ship. The code index gives each
  theme its own area (`code:tree theme:app`), `module:show` lists the theme components a module
  uses, and the wiki lists the named layouts. gate:31 runs eleven make lines, the scaffold's about
  page in its own layout. The generated `ThemeLayouts` no longer grows a method per layout.

- **gate:32 holds modules to no markup** (#156, epic #151). A new gate reads every file under
  `modules/` on disk and refuses templates and markup files by name, symbolic links, unparsable
  PHP and any HTML in a text file or a PHP literal. Literals fold with their concatenations, so a
  tag built from pieces still fails, and a bracket left open for a computed tag name fails too;
  inline output and HTML functions fail, and a controller may hold no `<` at all. The PHPStan rule
  `aic.controllerMarkupLiteral` retires into it, and gate:27 now grants `RawHtml` only to theme
  components. The suite has 33 gates.

- **A stream's element patch carries a component** (#115, epic #151). `TesseraEvents::patchElements()`
  takes a `Component` instead of a markup string; the response writer, as the new `EventWriter`,
  renders it through `Renderer::elements()` when the event body pulls the event. The tick stream
  hands Tessera the theme's `Tick` component, so no module class holds HTML. `Renderer` stays the
  only `Html` constructor and `Psr7ResponseWriter` the only reader of its markup; gate:9 keeps
  stream events off `Html`. The `/events` bytes are unchanged; gate:23 gains a `/ticks` step.

- **A controller names a theme layout** (#154, epic #151). A Page builds its document through the
  framework's `PageDocuments` (`content()`, `page()`), which replaces the site module's
  `HtmlLayout`, and may pass a layout name: `ThemeLayoutName::Focus`. A theme ships named layouts
  as `html--<name>.tpl.php`, `page--<name>.tpl.php` or both; each file it leaves out falls back to
  `html.tpl.php` or `page.tpl.php`. The build generates the `ThemeLayoutName` enum from the files,
  so a controller cannot name a missing layout, and resolves every fallback into a `match` with a
  `default` arm. A named page may read its own page data and regions (with `content`). Each layout
  has its own Tessera identity (`app-focus`), so moving between layouts answers a whole document.
  The fixture's `/stock` uses a focus layout (content and nav) and `/hello/{name}` a plain
  document with no banner. gate:9 keeps `LayoutName` to the generated enum.

- **The theme owns every component, layout and asset** (#153, epic #151). `config/app.php` names
  the theme; `themes/app/` holds `layouts/` (`html.tpl.php`, `page.tpl.php` and `Page.php`, whose
  Region properties are the regions), `components/<Name>/` (each Component class with its
  `.tpl.php`) and `assets/`. Modules hold no component, template or asset, and their manifests
  declare no presentation: `ModuleTemplate`, `ModuleTheme`, `ModuleAsset` and `ModuleAssetKind`
  are gone, and the build finds the theme itself. `make:component <Class>` writes into the theme
  and edits no manifest; `make:page` writes its own view there; `make:theme` prints the
  `config/app.php`, Composer and PHPCS lines to add. Every file in the theme's `assets/` is
  published, CSS bundled in path order. Deptrac's Theme layer keeps the theme off the modules;
  gate:26 refuses a Component, `templates/` or `assets/` in a module. `build/surface.json` gains a
  `theme` object and the wiki a Theme section. Asset URLs move from `/assets/site/` to
  `/assets/themes/app/`. Every page renders the same HTML as before; all 32 gates, the native
  site and the 185-expectation probe sweep pass.

- **Compiled catalog atoms and contextual markers** (#114). All 15 framework atoms now use
  fixed declared `.tpl.php` inputs and package-owned compiled classes. Conditional attributes and
  quoted-value control flow emit no block comments; ordinary body blocks keep their markers.
  Strict branch joins, loop exits and literal tag boundaries fail before publication when unsafe.
  Home uses one anchor with an optional attribute; all 11 Form sites prepare issued token strings.
  - All 3,282 original atom cases match exactly. Each PHP/native crawl pairing matches 93 responses;
    old/new pairings match 90 exactly and three changed Home responses after marker removal. Root
    and source fixture cover 463 runtime classes; a normal App covers its 163 classes. Each compiled
    desktop/mobile browser flow passes 23 checks. An actual App build preserves 14,384 vendor/package files.
  - Final Quality passes all 32 gates and both full Psalm passes, with 463 valid native runtime
    closures and 86 fresh site comparisons. The complete workflow replay passes all 186 expectations.
    Original native/session issue #150 remains open; no repair is claimed.

- **Declared rendering contracts and architecture** (#149, #120, #121). Reader, compiler,
  emitter and lookup require explicit identities. The shared link-safe source audit refuses
  unsupported and unclaimed inputs before publication. Authored components ending in Template
  remain visible in pairing, wiki and scaffold checks; generated classes remain in class tools.
  - Six new app-facing guides cover rendering, templates, Tessera, security, native execution
    and workflow. All twelve pages and README links are required. Method names, string constants,
    enum cases and development commands are checked against actual source inventories.
  - Final AIC32 gates and both full Psalm passes pass, with446 runtime classes and86 fresh site
    comparisons; complete workflow186/0/0. The installed-workflow source fixture passes30 gates
    and all446 classes freshly. A normal package-only App profile passes28 gates, both full Psalm,
    all163 app classes freshly and86 site steps. Each compiled desktop/mobile browser flow passes22
    checks. Its actual build preserves all14343 vendor/package files. Original runtime/template/
    public asset bytes are unchanged; the earlier native/session issue remains open without a repair claim.


- **Declared reference theme migration, part A** (#149). Every reference component uses an
  explicit `.tpl.php` mapping. The selected theme declares the former root CSS in the same
  cascade order. The old layout is removed, and the builder audits and retires its historical
  compiler outputs using their module ownership, class identity and provenance.
  - Missing planned zero-byte outputs now fail freshness checks. Final compiler compatibility
    removal and the six architecture pages remain required in part B before #149/#120/#121 close.
    Root and shipped formatter configs now check `generated/templates/`; a planted violation
    fails the actual formatter in both AIC and an installed app.
  - All32 gates, both full Psalm passes,446 runtime classes,86 fresh site comparisons,
    complete186 workflow expectations and22 compiled desktop/mobile checks pass. The updated
    installed app passes30 gates with all446 classes freshly probed. An earlier native upload403
    is preserved for investigation; no repair or relationship to the session defect is claimed.

- **Declared rendering generators** (#148). Component and default page makes register explicit
  `.tpl.php` sources. First-theme scaffolding creates typed region data, HTML/page templates,
  CSS and a usable exported layout service through the existing guard and manifest editor.
  Literal declaration collisions, missing compiled-template autoload setup and existing source
  refuse before writes. Installed agent instructions describe authored paths and build outputs.
  Module boundary scans follow live files after template retirement. Compiled provenance stays
  within the existing source limits. The real scaffold is regenerated through the make commands.
  - All 32 gates, both full Psalm passes and 186 workflow expectations pass. A generated installed
    app passes all 30 gates, 449 native classes, 85 site steps and 18 compiled desktop/mobile checks.
    The remaining reference migration and architecture pages stay in #149, #120 and #121.

- **Declared theme and typed template compilation** (#146, #147).
  Module manifests select the HTML/page layout, typed regions, theme assets and component
  mappings. Explicit sources compile into `generated/templates/`; the app theme and Greetings
  component consume this path. Full pages and fragments share the same render tree, escaping,
  tracked assets and CSRF metadata. Invalid ownership, paths, declarations and region placement
  fail before publication. Inspection reports the actual source and compiled identities.
  - Existing generators, remaining `.html.php` components and root CSS remain bounded transition
    work for #148/#149. All 32 gates pass with zero deferrals, both full Psalm passes are clean,
    and the complete installed-app workflow passes all 186 expectations. Native coverage is
    446 runtime classes and 84 site comparisons; compiled desktop/mobile checks pass.

- **Declared and cacheable public assets** (#55).
  Module manifests declare typed, nested asset inputs. The build publishes a generated lookup,
  full-set fingerprint URLs and byte-identical compatibility aliases. The early framework handler
  answers public requests before module factories, sessions or database work.
  - Canonical assets cache for one year with `immutable`; aliases revalidate. Strong ETags,
    strict HTTP dates, ordered preconditions and ranges use one verified byte/mtime snapshot.
    HEAD and 304 stay bodyless. Dynamic responses default to `private, no-store`.
  - Final cache-cleared 32 gates, both full Psalm passes, all 186 workflow expectations and
    compiled desktop/mobile checks pass. Earlier intermittent native-session corruption remains
    unresolved under #150; the operator authorized this delivery with that defect open.

### Fixed

- **Complete workflow probe evidence** (#55 prerequisite). Keep short diagnostic filenames unchanged and bound long names to200 bytes with a readable prefix and the complete label's SHA-256. Store the full output without truncation, including binary and empty payloads.
  - Refuse failed or partial writes explicitly. Stop the owned scenario server before an exceptional step returns, preserve its original failure and scratch diagnostics, and release the workflow lock.
  - All14 storage controls,5 live-process cleanup cases,41 focused expectations and all171 default workflow expectations pass. Final cache-cleared32 gates and both full-project Psalm modes pass.

- **Workflow failure diagnostics and inspection recovery** (#144, #145). Add read-only `workflow:logs` with exact selectors, full stored output, JSON metadata and explicit line windows. Retain all observed per-gate and abnormal aggregate output. Schema 4 records capture provenance and leaves historical completeness unknown.
  - Allow the first independent inspection after prerequisite recovery. Unchanged actionable repeats, ordinary faults and retry limits retain their holds.
  - The dependency checker recognizes namespaced internal classes through their actual required extension without user autoload. The existing import policy requires ordinary imports for PHP's Pdo namespace; both import rules remain enabled.
  - All 171 workflow expectations and 32 gates pass with zero deferrals. A genuine Codex run proves failure inspection, environment-only recovery and the counted independent return. Both Psalm passes exit zero, native site comparisons pass 72/72 and all 65 original output hashes remain identical.

- **Both Psalm analysis modes enforced** (#135, closes #131). Gate 13 always attempts full-project ordinary analysis followed by explicit taint analysis against the same config and working directory. It retains complete separate output streams and actual exits; either failure or launch error fails the gate without skipping the other attempt.
  - Root and shipped XML default to ordinary mode. Method exception and unused-code checking stay enabled; the approved return-type setting records that PHPStan level 10 already holds return types.
  - Workflow probes analyze real installed-package callers, and scenario 06 expects the ordinary unused-code failure alongside its prior four failures. Real AIC/App clean, type, unused, taint and combined controls prove both modes; all 152 workflow expectations, 26 focused controls and 32 gates pass with zero deferrals. All 65 valid output hashes remain identical.

- **Workflow console, surface and authoring contracts** (#143, final source child of #135). Surface readers construct checked literal field shapes, carried through console and wiki output. Command flags, nullable manifest calls and AST nodes use their actual checked values; edits retain their byte order and diagnostics.
  - Real command and installer failures are documented through existing callers. Installer ownership and agent-shell force refusals remain intact. Header separators use the actual column count, and elapsed text preserves the original numeric formatting.
  - All 104 remaining ordinary findings are removed: the complete approved diagnostic exits 0 with zero findings. All 151 workflow expectations, 235 focused controls and 32 gates pass with zero deferrals; all 65 valid output hashes remain identical. Public gate:13 remains taint-only until #135 delivers both full-project passes.

- **Workflow engine, guard and seeker contracts** (#142, second source child of #135). Checked phase snapshots, fixed-width entry rows and regex captures retain valid transitions, gate summaries, shell parsing and seeker ledger bytes. Actual exception contracts follow their existing callers.
  - Write protection preserves hard, soft and off decisions, symlink and vendor boundaries. Unreadable PHP scripts, grant versions and autoload paths refuse. Standalone rules retain strict comparisons of the gate suite's owned values.
  - All 83 scoped ordinary findings are removed; the complete report still exits 2 with 104 workflow findings for #143 and zero runtime/gates findings. All 151 workflow expectations, 153 focused controls and 32 gates pass with zero deferrals. All 65 valid build output hashes remain identical; parent #135 still owns final both-mode enforcement.

- **Workflow file, JSON and hook boundaries** (#141, first source child of #135). Readers check native values before use, preserve numeric-looking JSON names as strings, and keep strict refusals separate from optional-value fallbacks and malformed ledger skips. Guard rows use explicit checked fields; failed JSON encoding does not append a blank ledger record.
  - Checked regex and directory boundaries preserve capture/traversal order. Archive callbacks retain actual timestamp/path tuples; fixture directory failures propagate to the existing Held result. The code-index composition exposes its existing interface.
  - All 84 scoped findings are removed. Complete ordinary Psalm still exits 2 with 187 workflow findings and zero runtime/gates findings; #142/#143 and final both-mode enforcement in #135 remain. All 151 workflow expectations, 69 focused controls and 32 gates pass without deferrals; 65 valid output hashes remain identical.

- **Real tool registrations and checked launchers** (#140, final part of #134). PHPStan consumes PHP rule registrations and actual constructor factories; attributed PHPat callables retain all twelve named constraints. PHPCS and PHPMD consume custom XML generated from the classes they register.
  - The AIC build writes the two custom XML files; gate:30 checks them in both profiles, and app builds leave installed packages unchanged. Psalm loads real PHPCS class/token declarations. Typed Rector setup preserves every original builder property; configuration, autoloader, HOME, PID and worktree boundaries validate their actual values.
  - All 183 gate-tool findings are now removed across #138/#139/#140. Complete ordinary Psalm still exits 2 with 271 workflow findings and zero runtime/gates findings; #135 owns the remaining fixes and both-mode enforcement. All 151 workflow expectations and 32 gates pass without deferrals. A relocated App profile and all nineteen custom/architecture rule plants pass their controls; valid runtime outputs remain unchanged.

- **Generator and template type boundaries** (#139, second part of #134). Wiring writers retain class names and tuple/list shapes; template lowering checks AST expressions, names and regex captures before use. Missing factory receivers and parser/reflection failures receive located refusals with their original causes.
  - Valid generated wiring, templates, surface, assets and wiki output remain byte-identical across real builds. Generator exception contracts describe writer failures without adding them to generated runtime methods.
  - Complete ordinary Psalm removes all 55 findings in the 19 source files. Its report still exits 2 with 43 gate and 271 workflow findings; both-mode enforcement follows in #135. All 151 workflow expectations and 32 gates pass without deferrals, including 72 fresh native site comparisons.

- **Bounded workflow timeouts** (#137). One monotonic deadline covers command startup, input and execution. The runner verifies an isolated POSIX process group before launch, allows up to 250ms for termination, then forces that group to stop and drains output for up to another 250ms before reaping.
  - Nonblocking input/output prevents blocked input or closed output from bypassing the deadline. Actual exit codes, complete observed output and normal background server startup are preserved. The workflow package now declares `ext-posix`; a command deliberately starting a different session is outside this process-group boundary.
  - The timeout scenario now measures elapsed calls and owned worker identities, checks private pipe inheritance and an unrelated sentinel, and replaces global process matching. All 151 workflow expectations and 32 gates pass without deferrals.

- **Gate reader boundaries and contracts** (#138, first part of #134). Gate readers validate regex captures, JSON members, filesystem entries, response headers and process pipes before using them, and document the exceptions that escape. Empty process commands now refuse before capture files are allocated.
  - Shared private traits keep capture and string-collection checks consistent. Diagnostic messages, module checks and complete separate process output are preserved.
  - Complete ordinary Psalm removes 85 gate-tool findings: runtime and all 39 source files in this ticket are clear. The report still exposes 98 gate and 275 workflow findings and exits 2; #139, #140 and #135 remain open. The existing 32 gates and the full 143-check workflow replay pass.

- **Runtime ordinary Psalm analysis** (#133, part 1 of #131). Runtime exception contracts and checked PSR, PDO, SAPI, array and resource boundaries now have no findings in the complete ordinary diagnostic. Wiring, template and scaffold generators own the emitted contracts and their formatting.
  - Invalid typed configuration returns a plain HTTP 500 at boot; the console reports a clean error and exits 1. The approved Psalm policy keeps method exception checks and disables the incompatible global-scope check with its reason. PHPStan and semgrep retain the config-only environment boundary.
  - The ordinary report still exposes 183 gates and 275 workflow findings; its exit remains nonzero. Gate:13 stays taint-only until #135 completes both passes.

### Added

- **Native Codex app workflow** (#136). `workflow:init --client=codex` installs shared skills, a native independent seeker role, committed ownership and six native callbacks. Claude remains the default. Init retains edited files and unrelated hooks, with the existing preflight and operator-only force rules.
  - Operator readiness checks the actual installed pack and trusted enabled callback definitions. Native identity, patch paths and MCP destinations pass the existing workflow walls. Inspected shells run at the project root with closed input and no tty; a separate approval callback rechecks supported MCP requests.
  - Structured browser actions work for the primary agent at Check. Explicit absolute artifact filenames pass the same file walls; unsafe browser code, file transfer, unsupported mutations and shell escalation stay held. Client hook startup failures can still fail open; usage and limits are documented in `workflow/README.md`.

- **`bin/aic workflow:probe`, the probe sweep** (#119, split from #104). The engine's planted cases, replayed in throwaway apps so a workflow change is checked against every one of them, not re-proved by hand.
  - **The scenarios:** `workflow/probes/sweep/<nn-name>/scenario.php`, each a `ProbeScenario` of steps:
    - plants written, deleted or replaced as the operator (a text to replace that is not there once is a failure, so a stale plant never reads as a catch);
    - commands; `workflow:run` calls held to their outcome and report rows;
    - plan's lookups; the seeker's ledger filed through the guard's `returned` verb; guard calls with hook payloads;
    - the app served for the rendered check.
  - **What they replay:**
    - 01: the declaration audit, house rules and the rule-file freeze, the stale gate verdict, the frozen criteria and a completed run;
    - 02: composition and the retry budget;
    - 03 to 05: deferral, rendered and the gate timeout;
    - 06: four gates named by one code exit;
    - 07: six untrustworthy house rules;
    - 08: the guard;
    - 09: plan's grounding.
    
    `x-absent-plant` runs only by name.
  - **The answer:** one `PASS`, `FAIL` or `NOT RUN` line per expectation as it settles, each scenario's time, and `probe-summary: P passed, F failed, N not run.` It exits 0 only with none failed and none not run. With the database down, a scenario that needs it runs nothing and counts every expectation as not run. Each call's output stays in `var/probe/<scenario>/`.
  - **Where it runs:** AIC's own repository only, one scenario and one app at a time, never beside a gate run. Each app is deleted pass or fail; `--keep` keeps a failing one. It is not a gate: run it in Code of any ticket that changes `workflow/`, the gate runner, the gate list or a tool config that names `workflow/`.
  - **One app builder:** `workflow/probes/scratch-app.sh` (`make`, `look`) and `scratch-app.php strip`, shared with the seeker probe. Its `strip` is re-pinned to `ProjectProfile`, which holds the AIC roots since #130.
- **Fixed: gate:31 in an app with an open run** (#122, found by #119). The guard judged gate:31's in-memory makes and refused them, and an open run would have recorded them. gate:31 now makes unwatched (`MakeKernel(watched: false)`), and a make records `code.made` only where the guard watches it.
- **gitleaks allows the workflow's progress key** (#117, #119). `"key": "<xxh128>"` in each phase report and run event read as a generic API key wherever `var/workflow/` or `var/probe/` is scanned. Only that exact match is allowed; `var/` is not allow-listed.

- **`bin/aic make:*`, scaffolds that pass every gate** (#122, part 2 of #109). An agent makes a class with one command instead of writing it by hand and finding the folder, the docblocks and the manifest call by trial against the gates.
  - **The eight:** `make:module`, `make:page` (a GET page with a view of its own or `--component=<C>`, or `--post`), `make:api` (with its body in `src/Service/`), `make:component` (one promoted `title` and its template; `--export`), `make:block` (`--region`, `--weight`, `--prefix`), `make:command`, `make:job` and `make:migration` (`--version`, else now in UTC). Each writes its files whole in the kind's folder and adds its call to the manifest in place, with its `use` line in sorted order. There is no `make:form` and no `make:service`. They are dev-only, in `aic/workflow`, and `command:list` shows them as `dev`.
  - **Refusals:** a bad name exits 2 (no kind suffix, a suffix gate:26 reads as another kind, a reserved or badly formed module, a bad command, job, table or path); a collision exits 1 (an existing module, a route, command or job a manifest declares, a framework or workflow command, a page or block in a module that does not require `site`, a missing `--component`, a file already there). Nothing is written in either case, and a make never writes over a file. A manifest that does not return its `ModuleManifest` chain is refused with its file and line; add the call by hand.
  - **`make:module`** prints the composer.json and phpcs.xml.dist lines the build will ask for, and the next commands.
  - **The guard:** with `config/workflow.php`, a make asks the guard's edit wall about each target, so it is held to the phase and the File Manifest as an edit is. Each verdict is a row in the guard's ledger, and a soft nudge prints once. While a run is open, each make appends `code.made` with every file's xxh128 (`run-event.v1.json`).
  - **Output:** `--dry-run` prints the plan and writes nothing; `--json` answers with an `aic.console/1` envelope (`console.v1.json` gains `answer:make`).
  - **The proof, gate:31:** `modules/scaffold/`, the fixture's fourth module, is what ten make lines make. gate:31 runs the real commands over an in-memory copy of the tree without the module, compares the result byte for byte both ways, and checks that `make:module`'s two lines are the build's. Its message prints how to make the module again. gate:23 gains its three GET routes (72 steps).
  - **The pack:** the code skill tells an app's agent to prefer `bin/aic make:*` for a new class.

- **The guard judges a write by where it really lands** (#125). Found in #118's proof, where an agent followed a symlinked `vendor/aic/*` into AIC's own repository. Every write the guard sees (an edit, an MCP tool's path, a shell redirect, `cp`, `tee`, `sed -i`) is resolved to its real path, through the deepest existing folder for a new file, and refused at every enforcement level, run or no run, when it lands outside the project or under `vendor/`. Only `/dev/` stays open, so `2>/dev/null` still works. Proved in a scratch app whose `vendor/aic/framework` links back to this repository.

- **The code wiki** (#108). `composer run build` now writes `docs/wiki/`: an index and one page per module, generated whole from the module manifests, `build/surface.json` and the code index, and committed so a reviewer sees in the diff what a change did to a module.
  - **A module page:** namespace, manifest, requires and required by, exports, routes with their kinds, commands, jobs with their schedules, schedules, blocks, migrations in order, plugins, bindings, middleware, protected prefixes, factories, classes by kind folder (components beside their templates and template classes), the framework systems it uses (each linked to its section of `framework/docs/systems.md`), the other modules' classes it uses, and what other modules use of it. Notes go in `modules/<m>/README.md`, which the page links.
  - **The index:** every module with its routes by kind and class count, the requires graph as a mermaid block, every route, command, job and schedule, and a link to the architecture pages.
  - **Freshness:** gate:24 calls any page stale that the build would not write byte for byte, and a page for no module an orphan; the code index is rebuilt in full for it, so a hand-edited index cannot shape a page. A missing architecture page refuses the build.
  - **`bin/aic code:wiki [<module>|<Class>]`** renders a page live, recorded while a run is open. The guard refuses an edit under `docs/wiki/`, and a run that rebuilds pages it did not declare passes the declaration audit.

- **Plan's grounding check** (#118, part 7b of #91). Plan cannot pass until the engine, on a code index it rebuilds in full each attempt, finds the plan grounded.
  - **Real:** every File Manifest row is one file path with `create`, `modify` or `delete`; a modify or delete row names a file git lists; a create row names a path that is not there; no path appears twice; every Entry Points class exists or a create row makes it (by PSR-4, or the module convention for a new module).
  - **Looked:** the run's own `code.queried` events at plan show at least one `code:tree`, a lookup of every file it modifies or deletes and every existing class it names, an outline of each created file's area, and a `code:search` before each new class. A `code:refs` answer now counts for its subject's file only.
  - **Verdicts:** every reason at once, each naming the lookup to run; a miss is the agent's and spends no retry budget, and counts the lookups so far so new ones are progress; an index or event log the engine cannot read holds the run for the operator.
  - **The wall:** `var/index/` joins the guard's protected paths; a row hand-written into the index does not survive the rebuild.
  - **The proof:** each criterion planted in a scratch copy through the real guard and index, and a live session whose lookups grounded its plan.

- **Inspect commands for agents** (#109, part 1). `bin/aic` answers what the app declares, from `build/surface.json`, without booting the app or opening the database.
  - **The commands:** `route:list [<module>] [--kind=<Kind>]`, `command:list` (each command `runtime` or `dev`), `job:list` (with the schedules that queue each job), `schedule:list`, `module:list` (requires, dependents, counts), `module:show <name>` (the manifest as declared, with each export's users from the code index) and `kind:list` (contract, method, response, folder, count). They are dev-only, in `aic/workflow`: an install with `--no-dev` has none of them.
  - **Output:** plain text in columns, or with `--json` one `aic.console/1` envelope on one line, described by `workflow/schema/console.v1.json`. An unknown flag, a missing value or a wrong count of arguments exits 2 with the usage line; nothing found exits 1.
  - **The surface** now records each command's, job's and schedule's module, each module's bindings, middleware, protected prefixes and factories, and a `kinds` table. A manifest newer than the surface puts a stale line first.
  - **The record:** while a run is open, every lookup is a `code.queried` event; `module:show` names its module as the scope and the manifest and its classes as the files.
  - `CommandInput::arguments()` gives a command all its arguments; it compiles natively with the rest of the runtime.

- **Workflow modes and holds** (#117, part 3b of #91). A run is agentic or interactive, the agent can ask the operator a question, and a row the agent cannot clear goes to the operator instead of holding Stop forever.
  - **Modes:** `config/workflow.php` gains `mode` (Agentic, the default, or Interactive) and `humanComplete` (false), both frozen into run.json at begin. Interactive waits for the operator to confirm every phase exit; `humanComplete` makes an agentic run wait at complete. A confirmation waits as `paused` (exit 1) with the question in `awaiting`.
  - **Questions:** `bin/aic workflow:ask "<question>"` is the agent's; `bin/aic workflow:answer advance|stay ["<note>"]` or `"<answer>"` is the operator's, from a terminal only, refused in the agent's shell. Every answer is appended to run.json's `qa_history`; `question.asked` and `question.answered` join the event schema. An `advance` binds to the tree it was asked about, so an edit after the pause asks again. While a question waits, every write in the project is refused.
  - **The stall rule:** a holding row that repeats once with nothing changed (same check, status and words, same subject and spec) becomes `held` for the operator, so Stop releases.
  - **Stop by mode:** hard holds every run mid-phase; soft holds an agentic run and nudges an interactive one once; off lets it end.
  - **The shell wall** lets read-only git (`status`, `diff`, `log`, `show`, `check-ignore` and the rest, with no `-c`, `--output` or pager) and `sed -n <line>p` read protected paths; `find -fprint` and `-fls` are writes. It refuses php that loads the project's autoloader or names the workflow package (inline code, `auto_prepend_file`, a heredoc, a script); `bin/aic`, `php -l` and `php -S` serving the app (router `public/index.php` or `bootstrap/serve.php`, or `-t public`) pass, and any other server is refused.
  - **The proof:** a scratch project took each criterion through the shim and `bin/aic`, and one live headless session asked, ended its turn, and after the operator's answer wrote it into its spec.

- **AIC's architecture documents, part 1, and gate:29** (#107). `aic/framework` now ships `framework/docs/`, which an app's agent reads at `vendor/aic/framework/docs/README.md` before it builds.
  - **The pages:** the README (what AIC is, the reading order), `kinds.md` (the five entry kinds and the other kinds), `systems.md` (the ten systems, their namespaces, the layer ladder), `modules.md` (the manifest and every declaration, the build, the folders, exports and requires, assets), `gates.md` (every gate and its usual fix) and `conventions.md` (the code rules, each with its gate). They are written for an app: no ticket numbers, no AIC process.
  - **gate:29** fails the set when a page and the code disagree: a gate missing from gates.md or CONSTITUTION §0, an entry kind with no heading, a module folder missing from the table, a namespace in no system section or in two, a manifest declaration never named, an `AIC\…` name, `gate:N` or `composer run` script that does not exist, an anchor no heading answers, an unlinked page, a banned word, or more than two em dashes on a page. It runs in AIC's repo only.
  - **gate:15** now scans `framework/docs/` (its `docs` exclude matched any path part; it is anchored to the root) with two new rules: no AIC process names and no ticket numbers in the set.
  - **The pack** points the app's agent at the docs: the AGENTS block's new item 4 and the plan skill name `{vendor}/aic/framework/docs/README.md`.
  - **The proof:** each of gate:29's checks failed by name on a planted violation (15 plants, each reverted), and a banned word in a code span and two em dashes passed. Planted `docs/planning` and `#93` failed gate:15, and a dead link and a `(TODO)` failed gate:19.

- **The seeker and the AIC checklist** (#103, part 4 of #91). At code and at complete the engine holds a run until an independent reader has read its change against the spec and the AIC checklist, and found nothing CRITICAL or HIGH.
  - **The flow:** with every other row green, `workflow:run` answers `inspection-due` (exit 1). The coding agent dispatches the `aic-seeker` subagent with the prompt "Inspect the open run."; the seeker takes its scope from `bin/aic workflow:seeker-brief`, reads the diff and the checklist, and returns one ledger, which the agent pipes to `bin/aic workflow:seeker-report`.
  - **The ledger:** `Inspector:`, `Subject:` (the tree it read) and a table whose every finding cites a checklist id, or `(no findings)`. Anything else is refused with the format, and nothing is recorded. Filing needs a passing gate verdict on that tree.
  - **The proof that it ran:** the guard records each subagent return (PostToolUse `Agent`, a new `returned` hook) with its digest; an independent ledger is counted only when an `aic-seeker` returned exactly it. The guard also refuses any write made inside an `aic-seeker`.
  - **Holds:** open CRITICAL and HIGH findings hold the phase; MEDIUM and LOW are shown. Complete needs an inspection of the delivered tree. The hold spends no retry budget. The record is `seeker_inspection` and `seeker_finding` in the evidence store (schema v3) and a `seeker.filed` event.
  - **The pack:** `.claude/agents/aic-seeker.md` (`model: inherit`), the checklist (A1 to A9 for what only a reader can judge in an AIC app, L1 to L6 from Droost), and the skills' `inspection-due` steps.
  - **The proof:** live Claude Code sessions in a scratch app took a ticket with a module-boundary plant through all four phases: the seeker held it at HIGH, the agent fixed it, and the seeker marked it resolved. By hand, every malformed ledger and every dispatch case was refused as specified. The probe (`workflow/probes/seeker-checklist.sh`) caught A1 3 of 3, A3 2 of 2 valid reads, A7 3 of 3, and the clean control drew no finding.

- **The installer for new apps** (#105, part 6 of #91). `bin/aic workflow:init` installs the gated workflow in an app made from the demo, and a second run changes nothing.
  - **What it writes:** the agent's pack in `.claude/` (seven `aic-workflow-*` skills, the spec template, `/aic:workflow:start|continue|status`), `config/workflow.php` once (every lever written out, #104's two rules by their vendor path), `tickets/README.md`, the `AGENTS.md` block and the `CLAUDE.md` import between `<!-- BEGIN/END AIC WORKFLOW -->` markers, the guard's four hooks and `CLAUDE_CODE_STOP_HOOK_BLOCK_CAP` merged into `.claude/settings.json`, the `/var/` ignore line, and `.claude/aic-workflow.lock`.
  - **Edits are kept:** the committed lock holds the hash of what init wrote, so an unedited file is upgraded, an edited one kept, a retired one removed. Only the operator's `--force[=<path>]` from a terminal takes the shipped bytes back.
  - **Refusals before any write:** an unknown argument, an agent's `--force`, an open run, `aic/workflow` outside `require-dev`, settings.json that is not a JSON object, markers out of order, a symlinked destination, and the package's own repository (so it never installs here).
  - **Fail closed:** each hook command exits 2, naming the fix, when the guard's shim is missing; it used to exit 127, which Claude Code lets through.
  - **Guard and engine fixes found in the proof:** the shim hands the project's autoloader to the guard, which missed it when composer linked the package from a path repository; the pack's files and lock join the guard's protected list; an empty `site` with declared GET routes now holds the run for the operator (it failed, and the uncapped Stop hold kept the agent's turn alive with no end).
  - **Gates:** gate:26's shell admits `AGENTS.md` and `tickets/`; semgrep keeps AIC's own process out of the pack (`aic-pack-app-only`) and pack links off `claude/` (`aic-pack-link-names-claude`). Both were seen to fail on plants.
  - **The proof:** scratch apps showed every criterion: idempotence, a ticket by hand, edits kept, upgrade and retire, no clobbering of an existing settings.json and CLAUDE.md, six refusals, the missing shim refused. A headless Claude Code session told only "Start ticket 2." took it through all four phases with the pack's skills.

- **The code index** (#106, part 7 of #91, first half). An agent asks AIC's own code before it plans, and the run keeps a record of what it asked.
  - **The index:** php-parser over every file git lists (and an app's installed framework), plus the build's surface (routes with their kinds, commands, jobs, modules with their requires and exports), in `var/index/code.sqlite`. A refresh re-parses only what changed; this repository indexes in under a second.
  - **The commands:** `bin/aic code:index [--full]`, `code:tree` (systems with their layers, modules with their requires, dependents and routes, or one module, system or path outlined), `code:search <text>` and `code:refs <name>` (what refers to a symbol and what it refers to, or the candidates for a short name). They need no `config/workflow.php`, and every query refreshes the index first.
  - **The log:** while a run is open, each lookup appends a `code.queried` event (the files and scopes it showed) to the run's event log, which #102's guard walls. #118's plan check reads them.
  - **Boundaries:** `AIC\Workflow\Parsing\` is the only Deptrac layer that may reach php-parser. gate:2 admits `nikic/php-parser` for `workflow/composer.json` alone. Both were seen to fail on plants.

- **House rules** (#104, part 5 of #91). The workflow engine holds every run to the project's house rules: PHP files that judge the run's change, base against head, where the gate suite judges the tree.
  - **Declared** in `config/workflow.php` as `HouseRule`s. Each runs as its own process: `aic.house-rule/1` JSON on stdin, with base copies the engine writes so the rule runs no git. Exit 0 holds, 1 breaks, 4 defers (never a pass); a timeout, a missing file or any other exit did not run.
  - **Frozen:** `rule_files` (config/workflow.php, each rule and its probe directory, by sha256) is set at begin in run.json and `run.started`, and walled by the guard. A change holds the run (`rules`).
  - **Probed:** plan runs each rule on its `held-*` and `broken-*` cases (`probes`). A rule that does not bite holds plan for the operator. Code, check and complete run one `rule:<id>` per rule, and criteria may cite them.
  - **Shipped:** `gate-suite` (the gate runner, the gates' code and the tools' configs stay as they began; a module's PSR-4 line and PHPCS root are free) and `raw-html-grants` (no RawHtml grant added, raised or reworded). gate:28 runs their probes in AIC's own suite.
  - **The proof:** a scratch project showed the freeze, both rules failing on their plants, a deferral that holds nothing and cannot be cited, and six broken rules holding plan. gate:28 failed on a planted fixture. 29 gates green.
  - **Split:** `bin/aic workflow:probe`, the sweep that replays #101's planted cases, is #119.

- **The workflow's guard hook** (#102, part 3 of #91). A Claude Code hook holds the agent to the open run between `workflow:run` calls.
  - **The hook:** `workflow/bin/aic-guard.sh` (a shim) runs a PHP entry over `Guard/` classes; `workflow/pack/hooks.json` wires `edit` (Write, Edit, MultiEdit, NotebookEdit and any `mcp__*` tool), `shell` (Bash), `record` (every other tool) and `stop`. A crash refuses; `record` allows.
  - **The walls:** writes go only where the phase allows: no run, the ticket directory; plan, the spec; code, check and complete, the spec and the File Manifest; never the build's outputs. The run's state, the opt-in, the hook wiring, the package and Claude Code's global settings are refused at every phase, through an editor, an MCP path field or the shell. The operator's verbs (`workflow:reset`, a workflow command under a pseudo-terminal or a variable, `composer … --no-dev`) are refused in the agent's shell; a heredoc body is data.
  - **The Stop hold:** a turn does not end mid-phase. A check only the operator can clear is now `Held`: the run waits on the operator (`awaiting`, `run.held`), the agent's `workflow:run` is refused, and the operator's, from a terminal, resumes it (`run.resumed`).
  - **The ledger:** one line per hook call in `var/workflow/guard-calls.jsonl`; `workflow:run` ingests it into `tool_call` (evidence schema v2), so `BrowserCheck` now holds a browser-testable check with no browser call.
  - **Levers:** `enforcement` (frozen into the run) and `requireRun`, each hard (the default), soft (nudge once) or off.
  - **The proof:** probes in a scratch project hit every wall, the hold and the ingest, and a live Claude Code session was refused at plan and held at Stop. 28 gates green.

- **Engine-run gates and evidence** (#101, part 2 of #91). A workflow phase advances only on verdicts the engine measured itself. Each verdict is stored beside the subject hash of the tree it judged, so any later edit makes it stale.
  - **Plan:** the spec must read as a contract: criteria, a `### File Manifest`, and the new `## Entry Points` section of the pipeline template. It is then frozen with the project's gate list.
  - **Code, check and complete** run `composer run gate`, the spec freeze (a rewritten frozen row is a breach), the declaration audit (every changed path, exact, in the manifest) and the composition check (declared entry points against `build/surface.json` and its base-commit version, once gate:24 passed on the tree). Check and complete add the rendered check against the `site` in `config/workflow.php`; check reuses a gate verdict only while it is fresh; complete holds a deferred gate:21 or gate:23 and verifies each criterion's cited checks.
  - **`bin/gate-runner.sh`** prints one `gate-result: gate:N passed|deferred|failed` line per gate before the summary. A run whose lines, summary, exit code and frozen gate list disagree did not reach a verdict.
  - **The store:** `var/workflow/evidence.sqlite` (pdo_sqlite, schema v1). `maxGateRetries` failures of one check at a phase leave the phase to the operator.
  - **The proof:** a scratch clone ran three tickets through every planted case: an undeclared file; a stale verdict re-run; a Page built as an Api; a route built and not declared; a reworded criterion; gate:23 deferred at code and at complete; a killed gate run; a route answering 500; a spent retry budget. 28 gates green.

- **The workflow's run engine** (#100, part 1 of #91). `aic/workflow`, a dev-only package in `workflow/`, runs one ticket through plan, code, check and complete, one phase per `bin/aic workflow:run <ticket>` call, and only the engine writes the run's state.
  - **State:** `var/workflow/run.json` (schema v1, read strictly: bad JSON or an unknown key is refused by name and left as it is), the append-only `events.jsonl` in `aic.run-event/1` (`workflow/schema/run-event.v1.json`; a torn last line is skipped) and `history/` with each finished run and its spec.
  - **The ticket** moves with the run (`in-progress` with its phase, then `in-review` at `docs`), written the way `bin/ticket.sh` writes it. The plan phase's one check is that the spec exists; the engine-run gates and the rest of #91 arrive with #101 to #106.
  - **Commands:** `workflow:run`, `workflow:status`, and `workflow:reset`, which runs only from a terminal. An app opts in with `config/workflow.php`; without it every command refuses.
  - **Boundaries:** two phpat rules keep runtime code off the workflow and the workflow off everything but the Command kind; each failed on its plant. Every class tool reads `workflow/src`; gate:21 does not, since the package runs interpreted (430 classes, unchanged).
  - **The proof:** a scratch project ran a ticket to `completed` in four calls with 20 events, and every refusal exited 2 and wrote nothing. 28 gates green.

- **Components only, and RawHtml counted** (#99, part 2 of #87). No code path but the Renderer can make HTML, and the one sanctioned way round it is granted per class and counted.
  - **gate:8 rules:**
    - `aic.htmlConstruction`: `new Html` only in the Renderer, aliases and class-strings included.
    - `aic.htmlMarkupRead`: `->markup()` only in `Psr7ResponseWriter`, nullsafe and first-class callables included.
    - `aic.controllerMarkupLiteral`: no string holding `<` in a module's `src/Controller/`.
    - `aic.controllerReturnType`: a controller's methods return its kind's response only, so `JobsPage`'s line helper moved to `ScheduleLines`.
    - `aic.renderTreeInput`: `Region`, `Regions` and layouts take no markup.
  - **gate:9:** `RenderingArchitectureTest` keeps the render tree off `Html` entirely.
  - **`RawHtml`:** trusted markup written as it is, for a sanitized CMS body. There is no `HtmlResponse` kind (Chad).
  - **gate:27:** `bin/gate-raw-html.php` lists every `new RawHtml` with its place and reason and holds each module class to its `RawHtmlGrant` in `config/raw-html.php`: an exact count and a reason. It refuses `RawHtml::` outside the Renderer. The demo grants nothing.
  - **The proof:** every rule fired at its planted line and its controls passed, and gate:27 failed on each of its violation kinds. A granted page served byte-identical markup natively and under PHP. 28 gates green.

- **One Renderer makes HTML** (#98, part 1 of #87). Components are data: `Component` declares no method, a component is its public props and its template, and no controller, service, form or block builds markup.
  - **The Renderer:** `AIC\Component\Application\Renderer` is the only code that makes an `Html`, and `Psr7ResponseWriter` the only code that reads one. It writes a page's layout, regions, components and blocks through a `RenderPass`, which keeps Tessera's `<!--t:c-->` markers, keys and props tokens exactly as #37 and #70 spell them.
  - **Fragments by path:** a Tessera fragment is the same tree rendered by its path (`content/c0/NoteList.1`), so `ComponentRuns`, `Marker` and `Run` are gone. gate:23 gains that step (73).
  - **The lookup:** `composer run build` generates `ModuleTemplates` and one `<M>Templates` per module, ending at the atoms' hand-written templates (`AtomTemplates`, `ControlTemplates`, `FormTemplates`). It refuses a module component with no template.
  - **Templates** compile to `render(X, RenderPass): string`: a component through `child()` (`inline()` in a layout), a `Region` through `region()`. An `Html` echo is refused until #99.
  - **The demo:** pages hand `HtmlLayout::content()` a list of components, and form services return `Form` values. New atoms `Heading`, `Paragraph`, `HiddenInput` and `TrackedAssets`; new module components `SiteNav`, `Ticks`, `ContentPages`, `Greetings`, `Home`, `LineList`, `StockListing`, `StockLinks` and `FaqList`; `ContentViews` holds the page editor and its 404.
  - **The proof:** a crawl of 84 requests against main abc2964 found every page and fragment byte-identical (41) or equal once Tessera markers are stripped (43), the note pages' regions exact; 27 gates green; the browser check on DDEV and on the compiled site.
  - **Follow-ups:** #113 (an elephc carry: the template lookups use `if` chains), #114 (the atoms as templates), #115 (the tick stream's markup).

- **Plain PHP templates compile** (#97, part 2 of #88). `composer run build` compiles each gate:25-valid `*.html.php` into the `XTemplate.php` beside its component, and the `.tpl` grammar, `TemplateParser` and `TemplateLines` are gone.
  - **Static types:** the reader types every expression from the component's declarations, by reflection and the constructor's `@param list<T>` (through `phpstan/phpdoc-parser`, a new `require-dev`).
  - **Escaping by type:** a string is escaped; a number is cast, then escaped; `Html` is written raw; a `Region` as it renders; a component between `Name.N` markers, keyed by its `Keyed` key inside a loop. A list, a bool or any other object is refused.
  - **Real loops:** `foreach` and `for` compile to loops that append with `.=`, so `break` and `continue` mean what PHP means, and block markers stay balanced. `empty()` lowers by type, and a null test on a value that cannot be null is refused.
  - **Refusals:** each is `path:line: category: detail` (class name, property, loop type, condition type, echo type, component key, component type, not compilable). A loop part that would pass PHPCS's length or complexity limit is refused too.
  - **The four templates** (`NoteCard`, `NoteList`, `ContentArticle`, `AppLayout`) are now `.html.php`. Their components are data: promoted public props, built by `NoteViews::noteList()`, `ContentShowPage` and `HtmlLayout`. `Regions::region()` gives a layout its regions. The pages render the same bytes as before.

- **gate:25, the plain PHP template grammar** (#96, part 1 of #88). `bin/gate-templates.php` parses every `*.html.php` under `modules/` and `templates/` with php-parser (now a direct `require-dev`) and refuses, with file and line, every construct outside Chad's grammar, deny by default.
  - **The grammar:** inline HTML, `<?= ?>` with one expression, the alternative control syntax for `if`, `switch`, `for` and `foreach`, `match`, the component variable its typing line names, and loop variables. Property and array reads, literals, comparisons, logic, `??`, `?:`, `isset()`, `empty()`, concatenation, arithmetic, enum cases and class constants.
  - **Refused:** no function at all (the allow-list starts empty), no method or static call, no `::class`, no `new`, no assignment but a `for` counter, no `while` or `do`/`while`, and everything else.
  - **Placement:** a template sits in a module's `templates/components/` or in `templates/layouts/`.
  - **The class tools skip templates.** PHPStan, Psalm, PHPCS, PHPMD, Pint, Rector, Deptrac, phpcpd, semgrep, the dynamic-require scan and the Stop hooks leave them to gate:25 (Chad, 2026-10-21).
  - **The proof:** 38 planted templates each gave their one line. Two valid templates in the tree left all 27 gates green. gate:25 deferred until #97 converted the `.tpl` templates.
  - `FileLister` now lists files for both the asset orphans and the template finder.

- **Module assets, bundled at build** (#95, part 4 of #90). The site theme moves from `theme/` to the top-level `assets/`, which holds CSS only, and each module may bring `modules/<name>/assets/`.
  - **The stylesheet:** `composer run build` writes one `public/assets/aic.css` at the same URL: a header, each module's CSS by file name with the modules in requires order, then the theme last, so the site's theme has the final word. Each part sits behind a comment naming its file.
  - **The copies:** a module's other assets are copied byte for byte to `public/assets/<module>/<file>` and committed. Scripts are copied and never linked (Chad); a component that needs one declares it from #55.
  - **What the build refuses:** a subfolder (flat until #55), a name or extension the compiled site does not serve, a non-CSS file in the theme, `@import` and a relative `url()`.
  - **gate:24:** it names a stale bundle, a missing copy and an orphan under `public/assets/`, and the build deletes orphans there and nowhere else. `AssetBundle`, `ModuleAssets`, `BundledCss` and `PublicAssetOrphans` replace `ThemeBuild`.
  - **The demo:** the `#site-nav` rules move to `modules/site/assets/site.css`, and `modules/site/assets/favicon.svg` is linked from the layout, which ends the `/favicon.ico` 404 on every page. gate:23 fetches it on both runtimes (72 steps), and gate:26's shell allows `assets/` in place of `theme/`.

- **gate:26, the module boundaries** (#94, part 3 of #90). `bin/gate-modules.php` reads the module manifests, `git ls-files -co --exclude-standard`, each PHP file's symbols, the build's template classes and composer.json's `App\` prefixes, then holds five rules.
  - **R1:** a class's kind decides its `src/` folder, at any depth, and a kind folder holds only its kind. The kinds come from the interfaces through `Gates\Domain\ClassKinds`, which the surface manifest now shares; Repository and Form go by name suffix. A plain class sits in `Entity/`, `Service/` or `Form/`, and a module's root holds only its manifest, `src/`, `templates/components/`, `assets/` and `resources/`.
  - **R2:** at most 15 files per folder; `src/Migration/` is exempt.
  - **R3:** a module uses another's class only when that module exports it and this one requires that module.
  - **R4:** the requires name modules and form no cycle, through the build's own `ModuleGraph`, whose cycle message now names only the cycle.
  - **R5:** nothing outside `modules/` but the shell (`generated/`, `config/`, `bootstrap/`, `public/`, `templates/layouts/`, `theme/`, `build/`, the console and the build, this repo's framework and tooling, and the root files by name). Every `App\` prefix maps a module's namespace to its `src/`, and no PHP outside `modules/` and `generated/` declares an `App\` class.

  Each breach is one line naming the folder, the `->export(...)` or the `->requires(...)` to add. There is no deferral: an unreadable tree fails the gate. All 13 plants and the fail-closed read were seen to fail. The stock list's builder, `StockList`, moved from `src/Component/` to `src/Service/`, because it makes a component rather than being one.

### Changed

- **An app gets every gate from `aic/gates`** (#130, part 2 of #116). A project is either AIC's own repository or an app, decided from the tree, and the gates read each one's roots. An app runs every gate but 22, 28 and 29, and gate:21 probes only its own classes.
  - **The app's root files:** `vendor/bin/aic-gate init` writes the eight root files from `gates/stubs/` (the tools' configs with the app's paths, `pint.json`, `captainhook.json`). It appends the ignore lines and prints the lines composer.json carries; it never writes composer.json. A second run writes nothing, and it refuses in AIC.
  - **gate:30, suite files:** the root files are the package's stubs, `phpcs.xml.dist` with one root per module on disk, and composer.json carries the suite's scripts and plugins. In AIC it holds `pint.json`, `captainhook.json` and the `gate:N` aliases.
  - **gate:23's script is data:** `config/native-site.json` (`aic.native-site/1`, one step a line) holds the requests both sites must answer alike. AIC's 69 steps moved there; without the file, gate:23 defers. In an app it compiles the site with the framework from `vendor/`, since `bootstrap/serve.php` names framework classes no app class reaches.
  - **The house rule:** `gate-suite` lets a run add a step to `config/native-site.json` but not change or remove one, and it walls the stubs.
  - **The proof:** a scratch app with no `framework/`, `workflow/` or `gates/` ran 28 gates green. One planted violation per gate family failed its gate: style, types, layers, templates, the shell, native, dependencies, docs, secrets, and gate:30 twice.

- **The gate suite is the dev package `aic/gates`** (#116, part 1). An app on AIC copied `gates/` and every tool config by hand, and nothing kept the copy current. `gates/` is now a package, required by path like `aic/workflow`, that holds every gate.
  - **One command:** `vendor/bin/aic-gate` runs the suite, `aic-gate N` runs one gate, `--numbers` and `--list` name them, `tools` installs gitleaks, semgrep and shellcheck, and `serve` serves the compiled site. The list is `Gates\Application\GateSuite`: each gate's description, scope (`aic` for 22, 28 and 29) and command.
  - **Same commands as before:** `composer run gate` and `build` call the package, and each `composer run gate:N` is the one-line alias `aic-gate N`. The runner's output is unchanged byte for byte, so the engine reads the same lines, and it names the gates from `aic-gate --numbers`.
  - **Moved into the package:** every `gate-*.php` entry, the runner, the tool installer and `aic-build`, each rooted at the working directory. With them went `phpmd.xml`, `semgrep.yml`, `gitleaks.toml`, `composer-unused.php` and the elephc pins. The tools left the root's require-dev for the package's require. The build writes the wiki only when `aic/workflow` is installed.
  - **Bases and stubs:** `phpstan.neon`, `phpstan-architecture.neon`, `psalm.xml`, `deptrac.yaml`, `phpcs.xml.dist` and `rector.php` at the root now include a base in `gates/config/` and name only AIC's paths. Each include form was checked first against a planted violation. `captainhook.json` stays whole at the root.
  - **Plants that bite:** a lowered PHPMD limit in the base fails gate:10, a `bin/gate-x.php` at the root fails gate:26, and an edit to a base config breaks the `gate-suite` house rule, which now also walls composer.json's allowed plugins and the `aic/gates` constraint.

- **The root is AIC's fixture app** (#126, part A). The ten-module demo becomes three modules with every URL unchanged: `site` takes home, greeting and job; `note` takes stock; the new `account` takes auth and session. Content and faq are gone, so the surface has 29 routes, and gate:23 runs 69 steps where it ran 73.
  - **The reference:** the tag `demo-reference` (0fae488) keeps the ten-module demo. Its rebuild as an app of its own is #128 and #129.
  - **The build splits a module's handlers into parts:** `<M>Handlers` had to fit one 20-line method and a coupling of 15, so a module with this many controllers did not build. `HandlerParts` now writes `<M>Handlers`, then `<M>HandlersPart2` and on, each as large as fits, and `ModuleHandlers` merges them all.
  - **No framework code went dead:** a clone without content and faq ran gate:8 and gate:9 clean, and `framework/src` keeps its 17 `@api` tags.
  - **The seeker probe runs on the fixture:** a1 counts the greeting page's greetings, a3's `notes:stats` reads account's users, and the control fixes a home-page label. `make_app` now drops the files the working tree deleted. Result: a1, a3 and a7 caught 3/3 each, the control clean 2/2.

- **The seeker is one advisory pass at code** (#127). Chad wanted one seeker that checks the work and blocks nothing.
  - **One pass:** code answers `inspection-due` until one counted ledger is filed. The row then passes and names every open finding with its severity, CRITICAL included, and `workflow:status` shows it in the code report. Complete runs no seeker. `workflow:seeker-report` opens at code only and refuses a second counted ledger.
  - **The scope:** `workflow:seeker-brief` adds `one_hop`, the files one edge from each changed file in the code index (the classes it uses and the ones that use it), and drops `previous`.
  - **The prompt:** `aic-seeker.md` is a checklist. One line per item, `pass` or `fail <file>:<line>`, then the ledger table as before. It reads the spec, the diff and the one-hop files where the change meets them, nothing else; `code:search` is open only to ask whether something a new class builds already exists. `checklist.md` holds the nine checks of #127 as A1 to A9, then L1 to L4 (dead code, criteria and decisions, security, rebuilt).
  - **The probe:** `seeker-checklist.sh` works on today's tree again. Plan makes #118's lookups, the patches apply with two lines of context, PHPStan reads the package copy, gate:29 is stripped and the wiki stays. It counts `high` (CRITICAL or HIGH) where it counted `held`. Rerun: a1, a3 and a7 caught 3/3 each, the control clean 2/2.

- **The demo app is ten modules** (#93, part 2 of #90). `app/`, `resources/`, `config/routes.php` and every hand-written composition class are gone. The demo's features are now the modules site, home, greeting, note, session, auth, content, job and stock, beside faq. Each class sits in `modules/<name>/src/<Kind>/` as `App\<Name>\<Kind>\`, migrations in `src/Migration/`; component templates are in `modules/<name>/templates/components/`, the page layout in `templates/layouts/`, the downloads in `modules/site/resources/`.
  - **The manifest is a fluent value.** A manifest returns `(new ModuleManifest('<name>'))` with a wither per declaration: `requires`, `route`, `binding`, `block`, `plugin`, `migration`, `export`, `command`, `job`, `schedule`, `middleware` (with a `MiddlewarePosition`, today `AfterSession`), `protectedPrefix` and `factory`. It replaces #92's anonymous class implementing `Module`, and it holds a list of `ModuleDeclaration`s.
  - **New contract pieces.** A plugin list reaches a constructor through `#[Tagged(Type::class)]` on its parameter. A factory is a readonly module class whose methods return services built from values, matched by return type: `UploadRules` for the upload check, `AccessRules` for the sign-in config, which it builds from every module's protected prefixes.
  - **`generated/`.** The wiring moved from `app/Generated/` to `generated/` (`App\Generated\`) and gained `<M>Middleware`, `<M>Commands`, `<M>Jobs`, `<M>Schedules` and `<M>Prefixes`, their aggregators, and the facades `WebModules` and `ConsoleModules`. A generated class takes the context only when an object in it reads a root; the facade implements `RootlessCommandWiring`, `RootlessJobWiring` or `RootlessMiddlewareWiring` for a kind that reads none. A service used once is built in place, so two modules that use the same services do not generate copies.
  - **Framework kernels.** `AIC\Module\Application\AppKernel` composes the framework's own web wiring from the facade: the plugins, the handler context, the router, and the stack with the modules' middleware after the session. `ConsoleKernel` adds `migrate`, `migrate:status`, `queue:work`, `schedule:run`, the `notify` job and the framework's migrations, applied first, to the modules'. `bootstrap/serve.php`, `bin/aic` and `bin/aic-build` build only through them.
  - **Checks.** The build refuses a command, job or middleware of the wrong kind or module, a non-readonly or foreign factory, two factory methods making one type, a protected prefix that is no path, a command, job or schedule name taken by another module or the framework, a schedule that queues no job or has no five-field cadence, and a plugin list without `#[Tagged]`; each was planted once.
  - **What stayed the same.** `build/surface.json` lists the same 36 routes, 7 commands, 2 jobs and schedule, every route a module's; all 16 migrations stay applied with unchanged checksums; gate:23 matches PHP on all 71 steps.
  - **Gates and hooks.** gate:4 waits for source in `modules/`, and every tool and gate root names `modules/` and `generated/`. Found and filed: the elephc carry #112, which `AppKernel` and `ConsoleKernel` work around with an `if` per interface.

### Added

- **Modules: the manifest and build-time discovery** (#92, part 1 of #90). An app module is `modules/<name>/` with a manifest, `<name>.module.php`, returning an anonymous class implementing `AIC\Module\Contracts\Module` (`ModuleRoute`, `RouteMethod`, `Binding`, `PluginTag`), and its classes in `src/` as `App\<StudlyName>\`. `bin/aic-build` reads and checks every manifest, orders the modules by `requires`, autowires each controller's constructor at build time (roots from `AIC\Module\Application\HandlerContext`, bindings from the module and those it requires, readonly classes only), and writes `app/Generated/`: each module's own `<M>Routes`, `<M>Handlers`, `<M>Provider` and `<M>Migrations`, importing only that module's classes, then `ModuleRoutes`, `ModuleHandlers`, `ModuleProvider` and `ModuleMigrations`, merged after the hand-written app's and chained in parts so any number of modules fits within PHPMD's coupling of 15 and PHPCS's 20-line methods (a 25-module scratch build passed PHPCS, PHPMD, PHPStan and gate:21). `config/routes.php` returns its collector, and `bootstrap/serve.php` adds the modules' routes. gate:24 calls a missing, changed or orphaned generated file stale. Eighteen refusals each name the module and the fix, the two per-module lines included (a PSR-4 line and a PHPCS root, printed when missing). `build/surface.json` gives each route its `module` and lists the modules. Every class tool, gate:14, gate:16 and gate:21 scan `modules/`, and a phpat rule keeps runtime classes off the manifest contract. The pilot `modules/faq/` serves `/faq` and `/api/faq` with a binding, a block and an exported component, and is linked from the home page. gate:23 compares both (71 steps). Found and filed: the elephc carry #111. The hook `enforce-quality.sh` now runs PHPCS only on files inside gate:11's roots.

### Changed

- **gate:21 caches and runs in parallel; gate:23 defers as a whole without a database** (#110). gate:21 keys each runtime class on its closure's files and the toolchain (the compiler and its bridge libraries, host PHP, `elephc.toml`, `elephc.lock`, the probe program), reports a class whose key matched a green probe as `CACHED` (`.native-gate/cache.txt`), and probes the rest through a process pool, 8 at a time under `nice -n 10` (`AIC_NATIVE_JOBS` sets the cap). gate:21 took 596 s; a cold run now takes 13 to 55 s and an unchanged tree 0.5 s. A change reprobes only the classes whose closure holds it, and a failure is never cached. gate:23 checks the database with the app's `bin/aic db:ping`; when that fails, it defers before building, with one line naming the address. Every route opens a Postgres session (#41), so the old subset of database-free steps answered 500 on both sides. `NativeSiteStep` lost its `database` flag. The Stop hook `enforce-sast.sh` now runs semgrep over the repo filtered to the changed files, so a rule's anchored `paths` hold as they do in gate:15.

### Fixed

- **A component-only Tessera visit answers with those components only** (#83, Lotline #32). #71 added every other layout region to any visit with targets, so refreshing a filtered table sent the whole shell; now only a visit naming a region brings the rest. The demo's stock list lets a request's `limit` win over its props, which fill in for a refresh without one. gate:23 compares a component-only and a one-region visit (69 steps).

### Added

- **Column changes on an applied table** (#86, Lotline #26). `TableAlteration` gained `addColumn(name, ColumnType)` with `nullable()`, and `changeType(column, ColumnType, using = '')`, compiled one `ALTER TABLE` each. Column types come from `Schema::types()` (`ColumnTypes`, one method per type `TableBuilder` declares), which `TableBuilder` now builds from too; applied checksums are unchanged. The demo's `stock_items` gains a cost and a count date, then converts them to `numeric(10, 2)` and `date` as Lotline's vehicles need. The framework's migrations are listed in `App\FrameworkMigrations`, applied first.
- **Tessera props tokens** (#74, a child of #12). `KeyedComponent` takes a props token, an `EnvelopeCodec` envelope of the component's inputs, and `Region` renders `<!--t:c KEY TOKEN-->`; `TesseraProps::forTarget()` reads the token Tessera sends back in `Tessera-Targets` and verifies it through the new `EnvelopeCodec::openToken()`, so an altered token is refused. The demo's stock list keeps its `limit` across a refresh. PHPStan caches in `.phpstan-cache/` (each config its own), out of the shared temp directory. gate:23 sends an altered token (68 steps).
- **Tessera streams** (#73, a child of #12). Event streams send protocol 7's headers (`Cache-Control: no-store`, `Tessera-Protocol: 0`, `Vary`); `ServerEvent` takes an `id` and a nameless event is a `: keep-alive` comment; `TesseraEvents` builds `tessera-patch-elements` and `tessera-patch-signals`; every finished stream ends with `tessera-close`. `/events` sends Tessera ticks with ids and a signal per tick and resumes after `Last-Event-ID`; the new `/ticks` page fills live from it. gate:23 compares two resumed streams (67 steps).
- **Repeated writes by Tessera-Write-Id** (#72, a child of #12). A write carrying `Tessera-Write-Id` is applied once per visitor: the first copy runs and its answer is recorded in `aic_tessera_writes` (a framework migration), a repeat within ten minutes gets that answer again, or `409` while the first is unsettled, and a malformed id gets `400`. Ids are scoped by a hash of the session's CSRF token. `App\TesseraStack` composes Tessera's middleware. gate:23 repeats a write (65 steps). Found and filed: the elephc carry #78.
- **Tessera's forms and redirects** (#71, a child of #12). Every redirect answering a Tessera request becomes `200` with `Tessera-Location`, its cookies kept (`TesseraRedirectMiddleware`); `PageFullVisit` sends `Tessera-Full-Visit` (logout uses it). Submissions and actions are answered with fragments at the page's status, so a refused form comes back as a `422` region; error alerts carry `data-error-summary` and `Input` an `aria-invalid` flag; `PageDocument` allows `409`. A visit brings the layout's other regions too, and every fragment response renews the CSRF meta. The guard answers a Tessera request's stale token with `419`. The demo is enhanced throughout; links to non-HTML answers opt out. gate:23 sends three Tessera writes (62 steps).
- **Tessera's server side, slice 1** (#70, a child of #12, for Lotline #10). Tessera v0.1.0 is pinned in `config/app.php` (`TesseraRelease`: version and SHA-256 sums), and `composer run build` puts `tessera.csp.iife.js` and its map in `public/assets/tessera-0.1.0/`, downloading only what is missing and failing on a mismatch. The head carries the `tessera-layout`, `tessera-csrf-token` and `tessera-csrf-header` metas and `data-track` on the stylesheet and the script. Components and blocks render Tessera's `<!--t:c KEY-->` and `<!--t:b-->` markers with keys in its grammar (`KeyedComponent`, `cN`, `Name.N`, `Name.N:ID`). A request in another protocol gets `400` (`TesseraProtocolMiddleware`); a visit or refresh whose targets all exist under the same layout gets a fragment response (`text/vnd.tessera+html`, one `<template data-target>` per region or component path); every page response carries `Vary` on Tessera's headers. The demo keeps enhancement off until #71, except the nav and the stock list's refresh link. gate:23 sends five Tessera requests (59 steps). Found and filed: the elephc carry #75.
- **Blocks render for the request** (#58, from Lotline #14). `Block` is no longer a component: `component(ServerRequestInterface): Component` makes what it shows on the page it is placed into, and `Blocks::place()` and `PageDocument::withBlocks()` take the request. `Link` takes an optional `current` flag that writes `aria-current="page"`. The demo's `SiteNavBlock` links Home, Notes, Pages and Stock in `nav` and marks the current one; the theme styles it. #56's exemption covers `Block::component`, whose request a static block leaves unread. Found and filed: the elephc carry #69.
- **A kind method may leave its dictated parameter unread** (#56, from Lotline #13). gate:10 and gate:11 run AIC's own wrappers of PHPMD's `UnusedFormalParameter` and Slevomat's `Functions.UnusedParameter`, `Gates\Phpmd\KindAwareUnusedFormalParameter` and `Gates.Functions.KindAwareUnusedParameter`. They let go only the own parameters of a Page, Api, Stream, Command or Job method, by interface and method name, interfaces resolved to full names. Every other unused parameter still fails both, closures inside a kind method included. No suppression, no annotation, no parameter-name pattern. plan.md lists the files and settings an app copies.
- **Date, numeric and boolean columns** (#65, from Lotline #18). `TableBuilder::date()`, `numeric(name, precision, scale)` and `boolean()`; `Row::bool()`; the entity field types Date, Numeric and Boolean. Dates and numerics are strings both ways (`YYYY-MM-DD`, a decimal string), so money never passes through a float. A Boolean field takes a PHP bool, bound as `'true'` or `'false'` because PHP's PDO binds `false` as an empty string. The `Checkbox` atom. The demo's `/stock` adds and lists items with a price, a date and a certified flag, and gate:23 checks the round trip natively (54 steps).
- **Unique constraints and indexes on an existing table** (#66, from Lotline #23). `Schema::alter(table)` returns a `TableAlteration` with `unique()` and `index()`, compiled to one `ALTER TABLE ... ADD UNIQUE (...)` per constraint and a `CREATE INDEX` per index, and checksummed like the rest. `Table` and the new `Alteration` share a `Constraints` value, so `create()`'s statements are unchanged. An alteration that adds nothing is refused. The demo indexes `notes.created_at`, and creates `subscribers` and then makes its email unique.
- **Unique constraints, indexes and foreign keys** (#59, from Lotline #16). `TableBuilder::unique()`, `index()` and `foreignKey(column, table, foreignColumn, OnDelete)`, with `OnDelete` as `Restrict`, `Cascade` or `SetNull`, and `bigInteger()` for a column that refers to an identity. `Table` refuses a constraint or index on a missing column, an empty column list, `SetNull` on a required column and an index name over 63 characters. Unique and foreign keys go into `CREATE TABLE`, and each index follows its table as `CREATE INDEX <table>_<cols>_idx`. Existing migrations compile as before, so their checksums hold. The demo's `note_tags` migration uses all four.
- **Content pages** (#50, closing #10). `App\Content`: pages of plain text by slug (`content_pages`). `/pages` lists them, and `/pages/{slug}` shows one through a compiled template, escaped, in paragraphs. A signed-in user starts and edits them under `/account/pages`. `SiteHandlers` gathers the site's Api and Stream handlers. gate:23 checks `/pages` and a missing page (48 steps).
- **The demo app in feature folders** (#49, the first slice of #10). `App\Http` is gone: the app's classes live in `App\Site`, `Greeting`, `Note`, `Auth`, `Session` and `Job`, with the composition classes at `App\`. The placeholder page is now the home page, linking every demo. `GET /health` answers 200, or 503 when the database is down. gate:23 checks `/health` (46 steps).
- **Notifications** (#48, closing #13). `AIC\Notification`: `Notifier` queues one `notify` job per channel; `DeliverNotification` delivers through the `DatabaseChannel` (`aic_notifications`) or the `MailChannel`. The mail channel is our own SMTP client (`SmtpTransport` behind `MailTransport`, over `fsockopen`), with a `MailMessage` that escapes nothing into headers. `config/mail.php` reads `AIC_MAIL_*`, defaulting to DDEV's Mailpit. The demo's `/notifications` sends a message to both.
- **The scheduler** (#47, the second slice of #13). `AIC\Schedule`: schedules in code (a job, its payload, a five-field UTC cron `Cadence`), listed in `AppSchedules` and `surface.json`. `bin/aic schedule:run` queues each schedule due this minute once, guarded by the `aic_schedule_runs` ledger. The demo schedule queues its job every minute, and `/jobs` shows each schedule's last run. The README says how to run the scheduler and the worker.
- **Jobs and the queue** (#46, the first slice of #13). The fifth kind, Job: `run(JobInput): JobResponse` with the sealed results `JobDone`, `JobRetry` and `JobFailed`, each recording itself. `AIC\Queue`: a Postgres queue (`FOR UPDATE SKIP LOCKED`, stale reservations reclaimed), three attempts with exponential backoff, and a failed-job record; `bin/aic queue:work [max]` drains due jobs. `TableBuilder::integer()`. The demo's `/jobs` queues a job that retries once and one that keeps failing; `surface.json` lists the jobs. gate:23 reads `/jobs` (44 steps).
- **Authentication** (#9, closing M4). `AIC\Auth`:
  - `PasswordHasher`, with `PgcryptoPasswordHasher` (bcrypt at cost 12 in Postgres; elephc has no `password_hash`, and PHP's `password_verify` reads the hashes);
  - `UserProvider` and `UserCredentials`;
  - `Authenticator`: login regenerates the session id, logout ends the session;
  - `RequireAuthenticationMiddleware` with `RouteAuthConfig`: an anonymous visitor to a protected prefix goes to the login page with a same-origin `next`.

  Also: `Schema::extension()` with the `EnablePgcrypto` migration, the `PasswordInput` atom, and `PostedFields`. The demo gains a `users` table, `bin/aic user:add`, `/login`, `/logout` and a protected `/account`. gate:23 signs in with a random per-run password (43 steps).
- **Uploads** (#44, closing #8). A multipart post's fields and files reach the PSR-7 request: `serve.php` narrows `$_POST` and `$_FILES` into `SapiRequest`, and the extractor makes `UploadedFile`s. `moveTo` copies, then unlinks; elephc lacks `move_uploaded_file` (#45). `AIC\Form\Application\UploadCheck` refuses failed, empty and oversized uploads and any file whose first bytes are not an allowed `UploadKind` (PNG, JPEG, GIF, PDF, UTF-8 text); the client's claims play no part. New atoms: `FileInput` and `FormEncoding`. The demo's `/uploads` accepts and refuses alike natively; gate:23 sends multipart (36 steps).
- **Signed envelopes and safe redirects** (#43, the third slice of #8). `AIC\Secret`: `AppSecret`, read only from `AIC_APP_SECRET` (32 bytes or more, else boot fails), and `HmacSigner`. `AIC\Form`: `EnvelopeCodec` seals a string map as `base64url(json).hmac` in the hidden `aic_envelope` and opens it, refusing an altered one. `SameOriginPath` keeps redirect targets on the site. The note forms seal their note, so an altered or borrowed envelope answers 400 (`PageDocument` gains 400), and `/visits/forget` follows a same-origin `next`. `SessionCodec` is now `StringMapJson`. gate:23 runs with a fresh secret per run and checks both (31 steps).
- **The secure form post** (#42, the second slice of #8). `AIC\Form`: `FormGuardMiddleware` checks every POST, PUT, PATCH and DELETE before routing. The CSRF token (the `aic_csrf` field or the `X-AIC-CSRF` header) must match the session's, else 403, and a filled honeypot answers 400. `FormTokens::issue()` gives the session's token, 256 random bits. The `Form` atom takes a `FormToken` and renders the hidden token and the honeypot itself. The demo's forms carry it, and the theme hides the honeypot. `SessionIds` is now `RandomTokens`. gate:23 posts with each site's session and token and checks the guard (27 steps). An unsafe request without a token now answers 403 before routing.
- **Sessions** (#41, the first slice of #8). `AIC\Session`: a session of string values in Postgres (`aic_sessions`, a framework migration), behind a `__Host-aic_session` cookie (Secure, HttpOnly, SameSite=Lax). `SessionMiddleware` loads it, puts it on the request (`RequestSession::read()`), saves it and sets or clears the cookie; an unknown id gets a fresh session. Ids are 256 random bits from `random_int`. The demo's `/visits` counts visits and forgets them. `ResponseBuilder::withAddedHeader()`. gate:23 gains three session steps (24).
- **The project theme** (#39, closing #7 and M3). `theme/` holds ordered plain CSS: tokens with a dark scheme, the document and regions, and the atoms' `aic-*` classes. `composer run build` writes `public/assets/aic.css`, committed and kept fresh by gate:24. The layout links it; DDEV's nginx serves it, a reverse proxy does in production, and the app's `/assets/{file}` route serves it inline for the compiled site (gate:23 compares it, 21 steps). `FileDownload` with an empty name sends no `Content-Disposition`. `RequestedFile` serves both the downloads and the assets.
- **Blocks** (#38, the fourth slice of #7). `AIC\Block\Contracts\Block` is a component with a `Placement` (region, weight, route prefix or everywhere). Blocks are tagged plugins, and `PageHandler` places the matching ones in every page document after the page's own content, lightest first. The demo's `nav` shows a powered-by line everywhere and a note tip under `/notes`. #40 records the elephc gap for `instanceof` narrowing.
- **Layouts and regions** (#37, the third slice of #7). A Page returns `PageDocument(Layout, status)`: the layout names its regions and holds the page's `Regions`, each a checked name and its components, rendered as `<div data-region="name">`. One region renders alone (`Regions::html()`), the unit of #12's fragments. Components sit between `<!--aic:c KEY-->` markers (compile-time keys from templates, explicit keys in loops), and `@if` and `@foreach` between morph markers. `Html` is a component. Every demo page renders through `AppLayout` (`content`, `nav`), natively too. gate:21's bundler now loads a supertype first through a type-hint cycle.
- **Compiled templates** (#36, the second slice of #7). A component's `X.tpl` compiles at build time to `XTemplate.php` beside it: `{{ }}` escaped by default, `{!! !!}` for `Html` only, `@component()`, `@if`/`@else`/`@endif`, `@foreach (… as Type $var)` and `@use`. The generated class passes every gate as written (small chained part methods, typed loop mappers), and a template too big for one class is refused. `composer run build` writes them and gate:24 fails on a stale one. The note page and the note list render through `NoteCard` and `NoteList` templates, natively too.
- **Components and the catalog atoms** (#35, the first slice of #7). `AIC\Component\Contracts\Component::render(): Html`, with `Html` as escape-safe markup. The atoms with a caller (Alert, Badge, Button, Form, FormField, Input, Link, Textarea) render plain markup with `aic-*` class names and one escaping path. The greeting form, the note forms and the note list are built from them. All 142 runtime classes compile natively.
- **Byte ranges and Server-Sent Events** (#25).
  - Downloads honour one `Range`: 206 with `Content-Range`, 416 with `bytes */size`, and 200 with `Accept-Ranges: bytes` otherwise.
  - `EventStream` sends each `ServerEvent` from an `EventSource` as it comes (`text/event-stream`, not cached, not proxy-buffered).
  - The emitter writes bodies in chunks and flushes after each.
  - The demo `/events?count=N` streams ticks, natively and under php-fpm.
  - gate:23 gains the range and event steps (20 steps).
  - elephc's fork gains `flush()`.
- **The surface manifest** (#26). `composer run build` writes the committed `build/surface.json`: every route (method, path, handler, kind) and every console command (name, class, kind), the kinds read from the class's interfaces. gate:24 fails when it is stale. `RouteTable::routes()` exposes the declared routes.
- **The compiled site is the runtime** (#33). FrankenPHP is set aside (Chad).
  - `bootstrap/serve.php` serves one request with fresh state, and `public/index.php` runs it under PHP. DDEV serves that interpreted reference through nginx-fpm; the FrankenPHP add-on, `public/worker.php` and the worker-mode field are gone.
  - **gate:23, the native site:** every runtime class is bundled with `serve.php`, compiled with `elephc --web --web-isolation=pool` and served beside `php -S`. 16 steps are compared (pages, forms, API, download, 404, 405, and a note's create, show, update and delete). The database steps defer when Postgres does not answer.
  - `composer run native:serve` serves the compiled site for a browser.
  - `AIC\Frankenphp` is now `AIC\Sapi`, with `PhpSapiSink`.
  - Route parameters use `$n` group references.
  - The first native run found seven compiler gaps. Three are fixed in the elephc fork: x86_64 interface dispatch argument registers, `preg_replace_callback` on an empty subject, and every PHP regex delimiter.
- **Entities, CRUD from a controller** (#31, closing #6 and M2). `AIC\Entity`: an `EntityType` names a table, its generated key and its fields over a closed `FieldType` (Text, and CreatedAt, set to `now()` at insert). `EntityStore` queries, inserts (returning the key), updates and deletes by key. Unknown or unwritable fields are refused, and a missing key is `EntityNotFoundException`. `EntityQuery` builds `SELECT … WHERE … ORDER BY` with bound values. The demo app maps rows to a typed `Note` and serves `/notes`: list, create, show, edit and delete. A blank title answers 422 with the form, and an unknown note answers 404 (PageDocument gains 404). `Row::int()`. All 119 runtime classes compile natively.
- **Schema and migrations** (#30, the third slice of #6). `AIC\Schema`: a migration is a class with `version()` and `describe(Schema)`, which chains a fluent table builder (`identity`, `string`, `text`, `timestampTz`, `nullable`, `primary`). The builder makes a schema AST over `LogicalType`, compiled to Postgres DDL by `PostgresDdl`. `Migrator` applies pending migrations, each in one transaction with its row in the `aic_migrations` ledger (version, the sha256 of its SQL, applied_at), and reports each as applied, pending or changed. `bin/aic migrate` and `bin/aic migrate:status` run them; the demo migration creates `notes`. The Database contract gains `fetchAll`, `execute` and transactions. All 102 runtime classes compile natively.
- **The Command kind and the console** (#29, the second slice of #6). `AIC\Controller\Contracts\Command` is the fourth kind: `command(CommandInput)` returns the sealed `CommandResult` (lines and an exit code), which writes itself through `CommandWriter`. `AIC\Console\Application\Console` runs a command by name, and answers an unknown one with the usage and exit 2. `bin/aic` is the entry script, with `db:ping [setting]` (a server setting through a bound parameter; exit 1 when the query fails) and `greet [name]` (one line per Greeter plugin). The kinds guards cover Command, each seen to fail on a plant. All 88 runtime classes compile natively.
- **The database connection** (#28, the first slice of #6). `AIC\Database\Contracts\Database::fetchOne()` runs a parameterised query (`?` placeholders) and returns a typed `Row`. `PdoDatabase` opens PDO pgsql on first use and keeps one connection per worker, and a failure is a `QueryException` naming the SQLSTATE. `DatabaseConfig` is typed config from DDEV's `PG*` environment (`config/database.php`). `/api/status` reports the database server's version. gate:3 now counts an `ext-*` require as backing its extension's classes. All 78 runtime classes compile natively.
- **Plugins** (#5, completing M1). `AIC\Container\Application\Container` is the PSR-11 container: `singleton()` factories, `tag(Type::class, Service::class)`, `tagged(Type::class)` in tag order, `freeze()` at boot, and cycle detection. Service providers register through the `ServiceRegistry` contract. AIC's first custom PHPStan rule, `TaggedServiceTypeRule` (gate:8), refuses a tagged service that does not implement its type, and was seen to fail. The greeting page lists the app's two Greeter plugins. 73 runtime classes compile natively.
- **The kinds** (#22, the last slice of #4). Page, Api and Stream (`AIC\Controller\Contracts`) each have one method and their own sealed response: PageDocument (200 or 422) and PageRedirect (303 by default), JsonResponse (a `JsonSerializable` body), FileDownload. A response writes itself through `ResponseWriter` (`Psr7ResponseWriter`), and PageHandler, ApiHandler and StreamHandler adapt each kind to PSR-15. Three phpat guards, each seen to fail: no class is two kinds, no app class is a bare PSR-15 handler, and the responses are sealed. Routes gain POST. The app's entry points are all kinds: the placeholder page with a greeting form (303, or 422 in place), `/api/status` and `/download/{file}`. This closes epic #4: request in, response out, natively compiled, 64 runtime classes.
- **The kernel and the composition root** (#21, the fourth slice of #4). `AIC\Kernel\Application\Kernel::serve()` takes a SAPI request to a response: it extracts through the `RequestExtractor` contract and answers through the PSR-15 stack. Malformed input answers 400 and anything uncaught a plain 500, so no error escapes into FrankenPHP. Wiring is code: `AIC\Kernel\Infrastructure\SapiServices` builds the framework's SAPI and HTTP pieces from the worker's sink, and `App\AppServices` builds the app's handlers, router, stack and kernel. The worker builds both once and emits each response. All 43 runtime classes compile natively.
- **Routing and the PSR-15 stack** (#19, the third slice of #4). Routes are declared in `config/routes.php` (`RouteCollector::onGet()`, `{name}` and `{name:int|slug|uuid|any}` placeholders) and matched by `AIC\Routing\Domain\RouteTable`: the fewest parameters win, HEAD answers on GET routes, and a miss answers 404, or 405 with `Allow`, through `RouteErrorMiddleware`. The router hands the matched handler the request with its parameters as attributes. `AIC\Middleware\Application\MiddlewareStep` chains PSR-15 middleware. `ResponseBuilder` makes responses. The app's first handlers live in `app/Http`, so every gate now runs with no deferral. All 39 runtime classes compile natively.
- **HTTP with typed input** (#20, the second slice of #4). PSR-7 messages and PSR-17 factories (`AIC\Http`), and the SAPI request and response (`AIC\Frankenphp`): the worker narrows `$_SERVER`, the extractor builds the request, and the response goes out through the emitter and a SAPI sink the worker implements. A query or form field is a string, a list or a map of strings; deeper nesting answers 400. Headers are stored flat and refuse line breaks. `mixed` appears only on PSR overrides; semgrep's phpdoc rule gained the `#[Override]` exemption PHPCS has (Chad). All 21 runtime classes compile natively.
- **Typed config** (#18, the first slice of #4). `config/app.php` returns an `AIC\Config\Domain\AppConfig`, a `final readonly` object whose `name` must not be blank. The worker requires the file once, at boot, and renders the name. Config files are analysed like code. `AppConfig` is the first runtime class since #15, so the native gate runs again.

### Changed

- **Component and block markers are Tessera's** (#70): `<!--t:c KEY-->` … `<!--/t:c-->` in place of `<!--aic:c ...-->`, and `<!--t:b-->` … `<!--/t:b-->` in place of `aic:if` and `aic:each`. Region keys are `cN` (or a `KeyedComponent`'s), template keys `Name.N` and `Name.N:BINDING`.
- **Mixed values at array and object boundaries** (#54, fork PR #14, c114cb89a). elephc now passes a `mixed` value to a declared `array`, `?array` or class-typed parameter or return and checks it at run time with PHP's `TypeError`, so `ServerRequest::withParsedBody()` hands the array straight to `withQueryParams()`, and `UploadCheck::check()` returns the first matching kind's label from a plain loop. Narrowing that validates input stays. plan.md's Mixed values rule now lists only what elephc still refuses: `iterable`, closures held in variables or called through `call_user_func`, and `array_combine` over `array_map` results.
- **The native workarounds whose compiler fixes landed are gone** (#53). Fork PRs #10 to #12 made several shapes compile, so AIC code no longer works around them:
  - `UploadedFile::moveTo` renames the upload, now that `rename()` crosses filesystems (#45).
  - `PageHandler` and `ContentShowPage` call the narrowed value directly, since `instanceof` narrows an interface-typed value (#40).
  - The notes citing those gaps are gone.
  - plan.md's native-style rules list only what still fails, and record what compiles now.
- **Dead-code detection** (#15). `shipmonk/dead-code-detector` replaces the abandoned `tomasvotruba/unused-public` in gate:8. It checks methods, constants, enum cases, and properties never read or written; dead cycles and transitively dead methods; and it does not count a call over an unknown type as usage. gate:0 reports no abandoned package. The gate classes lost their `@api` tags, which had hidden their members from both dead-code checks. The detector found the unused `RelativePathComputer` (deleted) and the caller-less `AIC\Routing\Domain\Method` cases (the class waits for #4). gate:21 defers until runtime code returns.

### Added

- **The four-phase workflow** (#3). `CONSTITUTION.md`, trimmed to one package. The commands `/work`, `/work-lite`, `/pipeline:plan|implement|check|complete`, `/commit`, `/spec`, `/scope-split`, `/bug` and `/qa`. The hooks for the phase gate, write scope, docs before code, MCP config, phase evidence, pipeline completion, browser check, quality, SAST and secrets, wired in `.claude/settings.json`. The skills `elephc-carry` and `playwright-testing`. gate:22, the pipeline-doc sync. The pipeline templates live in the planning repo.
- **The native gate, gate:21** (#14). Every runtime class under `framework/src` and `app` is compiled, linked and run with the fork's elephc, and its output compared with PHP's. The first runtime class is `AIC\Routing\Domain\Method`.
- **The gate suite** (#2). `composer run gate` runs 21 gates (gate:0 to gate:20) on the host, and `bin/gate-runner.sh` reports every failure in one run. The gate code is dev-only, in `gates/` (`Gates\`). captainhook installs the git hooks.
- **The workspace skeleton** (#1). `aic/app` at the root, `aic/framework` in `framework/` through a path repository, the FrankenPHP worker `public/worker.php`, DDEV with FrankenPHP and Postgres 17, and the build step `bin/aic-build`.

### Fixed

- **Hook checks on long transcripts** (#16). Every early-exit reader fed by a pipe in `.claude/hooks/` and `bin/` (`grep -q`, `grep -m`, `head`; 15 sites in 8 scripts) now reads a here-string or a process substitution, or `awk 'NR == 1'` takes the first line. Under `pipefail` such a pipe fails once its input outgrows the pipe buffer, as PR #11 found in `enforce-completion.sh`. The semgrep rule `aic-no-early-exit-pipe` (gate:15, which now scans the hooks) keeps the pattern out. The completion hook's block message says how to test a block against the transcript; there is no ceiling on repeated blocks.
- **Completion evidence on a long session** (#3, found live). `enforce-completion.sh` piped the session's command list into `grep -q` under `pipefail`. Past the pipe buffer, `grep -q` exits on its first match, `echo` takes SIGPIPE, and the pipeline fails (141), so a gate run that happened read as missing and Stop blocked in a loop. The checks read a here-string now.
- **Memory in Documentation** (#3, found by #15). `/pipeline:complete`'s write scope now includes the project's auto-memory directory. Its memory step writes there, and the scope hook blocked it.
- **Hook project root** (#3, found live). The hooks take the root from `$CLAUDE_PROJECT_DIR`, falling back to the git root. Starting from the session's working directory found the nested planning repo whenever the shell sat in `docs/planning`, and the MCP-config hook then blocked every write.
- **Hook command detection** (#3). Old AIC's hooks recognized only Skill-tool invocations of the workflow commands. A command the user typed is recorded as `<command-name>/…</command-name>`, so it never made a session a pipeline session.
- **Two hook checks that never ran** (#3). The SAST hook's semgrep check looked for `.semgrep.yml` and the quality hook's PHPCS check for `phpcs.xml`; the real files are `semgrep.yml` and `phpcs.xml.dist`.
- **Two template defects** (#3):
  - The pipeline spec template started at `Phase 1 — Plan PASS`, so an unconfirmed plan passed the phase gate.
  - The notes template carried an empty `## AAR` heading, so an AAR that was never written passed the completion hook.
- **phpat rules that never ran** (#2, #14). phpat runs only rule classes registered with the `phpat.test` tag, and old AIC registered none. Built-in classes now count as dependencies, so the no-Swoole rule can fail.
- **Git hooks on old commits** (#2). Only the enabled git hooks are installed. A disabled hook still ran captainhook, which failed on any checkout older than `captainhook.json`.
- **`bin/ticket.sh` fixes** (#1):
  - JSON escapes are kept on update.
  - File modes are kept on every write.
  - A partly invalid update is refused instead of half-applied.
  - Phases are validated, and a reopened ticket drops its `closed` date.
