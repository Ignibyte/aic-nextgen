# Gates

`composer run gate` runs every quality gate, one after another, and keeps going after a failure so
one run names every failing gate. Each gate prints one `gate-result: gate:N passed|deferred|failed`
line, and the run ends with one `gate-summary:` line. One gate runs alone by its number:
`composer run gate:21` runs the native gate.

## Where the gates come from

The suite is the dev package `ignibyte/aic-gates`: every gate's code, its entry scripts, the runner, the
build (`aic-build`) and each tool's base config. `vendor/bin/aic-gate --list` names every gate
with its scope and description, and `vendor/bin/aic-gate 21` runs one, as `composer run gate:21`
does. A tool's config in the project (`phpstan.neon`, `phpcs.xml.dist`, `deptrac.yaml`,
`psalm.xml`, `rector.php`) includes the base and names only the project's paths, so a change to
a base reaches the project on `composer update`. Run every gate from the project's root, where
composer runs scripts.

An app requires `ignibyte/aic-gates` for development and runs `vendor/bin/aic-gate init` once: it writes
the root configs, adds the ignore lines, and prints the lines composer.json carries (the
scripts and the allowed plugins), which the app pastes in itself. gate:30 holds those files to
the package's, so `init` again after `composer update` brings them back in step. gate:23 replays
the app's own requests from `config/native-site.json`: one step a line, each the method, path,
form, extra header and status both sites must answer alike. A new route adds its step. Both sites
run against one database, so a record each creates gets its own id: a step with `captures: true`
takes its answer's `Location` as `{note}` for the next steps (a path, which a later step may extend,
`{note}/delete`), and that path reads as `<captured>`
in each site's answers before they are compared (#178); when it ends in a number, that number is
one of the site's record ids. The two answers may then differ at a number written after a `-` or a
`=` (`notification-12`, `?after=12`) only where the PHP answer has one of its ids and the compiled
answer one of its own, every other byte equal (#217): a small id never masks `utf-8` or
`initial-scale=1` on one side. A time to the minute reads `<time>` (#214), with a space or ISO's `T` before the hour (#395). Two bodies that are byte-identical as sent are never a difference, so no
mask applies to them: a static script holding `=500` stays alike when one pass captured id 500 (#236). A record no Location names (a form that
answers in place) is reached through a list instead: a step with `"capture": "/app/leads/"` keeps the
first link in its answer under that prefix as `{note}` (#200). `{location}` is the path and query of the last
`Location` any step was answered with (#212), for a redirect that names its record in the query
(`/app/reports?export=7`). A step on an event stream that stays
open sets `"events": N`: gate:23 reads that many events and hangs up (#202). A page that exists only after a
job runs (an export's download) is reached by a step with `"work": true`: gate:23 runs the app's
`bin/aic queue:work` before sending it, on each site's pass, and a worker that fails is a difference
(#209). `"work": "<worker>"` runs an interpreted worker's `workers/<worker>/bin/aic.php queue:work`
instead, for a page that waits on a worker's job (#336). Both passes share one database, so a record a pass leaves behind for the gate user (a
notification an export job sends it) shows in the next pass: a step's `"console": "<command> <args>"`
runs the app's `bin/aic` with those words before it, on each pass and before the worker, so the app
starts that record afresh (`"console": "inbox:forget gate"`), and a command that fails is a
difference (#210). A form posts multipart when it starts with
`multipart:`; a value `@path` uploads that file, relative to the project root
(`multipart:aic_csrf={csrf}&photo=@tests/fixtures/car.jpg`), and sends `application/json` when it
starts with `json:` (#316), the rest its body: `json:{"jsonrpc":"2.0","id":1,"method":"ping"}`. A step's path or form may name a published asset as
`{asset:<name>}`, its name in `build/assets.json`, which gate:23 replaces with that asset's alias path
before either site sees the step (#251): `@build{asset:tessera/tessera.csp.iife.js}` uploads the pinned
script, so a Tessera pin bump changes `config/app.php` and no step. A name the catalog does not list
refuses the script. The extra header may hold several
lines joined by `\r\n` (`Range: bytes=0-4\r\nIf-Range: \"x\"`).

Gates 15, 17 and 18 run semgrep, gitleaks and shellcheck. `vendor/bin/aic-gate tools` installs
each at the version AIC's own gates run, into `tools/` or linked from there (semgrep lives in a
virtualenv per host under `~/.cache/aic-tools/`), and each gate looks in `tools/` first. A gate
whose tool is missing fails; it never passes by skipping (#282).

Browser tests (#174) are Playwright specs in `tests/browser/`. `init` writes the root
`package.json` and `package-lock.json` that pin Playwright 1.62.1 and ignores `/node_modules/`;
`vendor/bin/aic-gate tools` runs `npm ci` and installs Chromium. gate:23 runs every kept test
against the compiled site it serves, with the gate user's login in `AIC_GATE_LOGIN` and
`AIC_GATE_PASSWORD`, and fails on any failing test or on Playwright missing or at another version.
A test also gets the sites' database settings (`PG*`) and `AIC_PHP`, the PHP the gate runs, so a
look runs the app's console itself, as `tests/browser/jobs.spec.ts` runs the queue worker
(`$AIC_PHP bin/aic queue:work`) and then sees the job's effect, on whichever site it tests (#225).
`vendor/bin/aic-gate browser [--base-url=<url>] [<spec>…]` runs tests against any site with the
same config, `gates/browser/playwright.config.mjs`; a workflow run takes its looks with it.

`config/native-site.json` may hold `console`, a list of `bin/aic` lines (split on their spaces)
gate:23 runs once the gate user is made, before any step: the fixture grants that user a role there
(`"role:assign gate gate-auditor"`) (#304). Their exits are not judged; the steps that need
them are.

gate:23 also serves a stub upstream beside the two sites (#305): PHP's built-in server over
ignibyte/aic-gates' `bin/gate-native-site-stub.php`, with four workers, on a free port both sites
know as `AIC_UPSTREAM_STUB` (and `AIC_UPSTREAM_STUB_TOKEN`, `stub-token`). It answers `/echo`,
`/status/201`, `/status/503` and a `/slow` that takes half a second, so an app's steps can call an
upstream with fixed answers. The stub and the two sites take three distinct free ports, drawn
from the kernel with every socket held open until all three are read (#340).

`config/native-site.json` may also hold `profiled`, steps written as `steps` are (#234). After the
plain pass and its browser run, gate:23 restarts both sites from the same build with
`AIC_PROFILER=1`, sends each profiled step to each, and compares the answers as before, with the
profile ids, browser keys and toolbar links masked. It then reads the two profiles each step names
in `X-AIC-Profile` from `aic_profiles` and compares what they recorded: handler, kind, status,
method, path, query, the Tessera headers both ways, the posted field names, every statement's SQL
in order and every template's path and class; never a time. A difference names the step and the
first member that differs, prefixed `PROFILED`. Browser specs whose file name starts `profiler` run
in this pass only, and skip themselves without `AIC_PROFILER`. With no `profiled` steps there is no
second pass.

`config/native-site.json` may also say `"sqlite": true` (#372): once gate:23 passes on Postgres it migrates a
fresh `.native-site/gate.sqlite` with the app's `bin/aic migrate` and runs again with `AIC_DB=sqlite`, its lines
after `gate:23 — the SQLite pass`. That pass skips every
step `postgres` names, a list of the step names that need a form only Postgres has (similarity, JSON containment).
Its kept looks skip each spec `postgresLooks` covers (#379), a list of spec paths or folder prefixes (`tests/browser/`
for all of them), for looks that set up or read rows in Postgres's SQL; the Postgres pass runs them. The two
sites link their own SQLite libraries, so the comparer masks the version. Steps on a fresh database read only
what earlier steps made, so a step or a look never reads a row only a long-lived database holds. gate:23 sends
every step to the PHP site and then every step to the compiled site, so on SQLite it copies the migrated file, the
gate user in it, before the PHP run and puts it back before the compiled run (#395): both runs start on one file. A
Postgres database is shared and already in steady state, so that pass copies nothing. The SQLite pass also runs on its own
stored files (#397): it moves `var/storage` to `.native-site/storage.kept`, runs on an empty one that goes back with
the database file between the two runs, and puts the app's files back after it. A `storage.kept` an earlier pass
left behind stops the pass until the operator puts it back.

`config/native-site.json` may also hold `sockets`, WebSocket conversations (#32). gate:23 then
compiles the socket server (`bootstrap/socket.php` over the site's bundle) into
`.native-site/socket/main`, starts it and `bin/aic socket:serve` on two more free ports, and plays each
conversation on PHP's, then, two ticks later, on the compiled one. A conversation is one connection:
the upgrade to its `path` with the site's own `Origin` (another site's with `"origin": "other"`), then
each `send` (`frame` text, binary or ping, its `data`, and `read`, the frames to wait for). A
transcript is the status line, then `text:`, `pong:` and `close:<code>:<reason>` entries, `timeout`
and `eof`; two transcripts that differ fail, prefixed `SOCKET`. So does a PHP upgrade answering
another status than the conversation's `status`, and a socket in `build/surface.json` that no
conversation opens with 101 (`UNOPENED`). Both socket servers start before the kept browser tests, and
both sites and both servers run with `AIC_SOCKET_ORIGINS` (the two sites' origins) and `AIC_SOCKET_URL`
(the compiled socket server), so a test's page opens its socket on the compiled server
(`tests/browser/chat.spec.ts`).

The base NEON files include PHP configs that register the actual PHPStan rules and tagged
architecture services. PHPat's attributed callables return every named architecture rule. PHPCS
and PHPMD read custom XML generated from their custom classes. AIC's source build writes those
two package files; an app consumes them without writing its installed package. gate:30 compares
them with their writers in both profiles. Missing or stale package XML requires a rebuilt or
reinstalled package; `aic-gate init` restores the app's root stubs.

Root Rector configs call the package's typed setup with their own root and paths. Psalm's
bootstrap loads PHPCS's installed autoloader and token definitions, since PHPCS does not expose
those declarations through Composer's class map.

Gate 13 runs two complete project analyses against the same root `psalm.xml` and working
directory: ordinary first, then `--taint-analysis`. Both are attempted even when the first
fails. Their complete stdout and stderr are preserved, each mode reports its actual exit,
and either failure fails the gate. A process error is reported separately, without claiming
an observed exit, and does not skip the other attempt.

Root and shipped configs default `runTaintAnalysis` to false so pass one is ordinary. The
second pass explicitly enables taint. Method exception and unused-code checks remain on;
the approved `restrictReturnTypes` setting is false because PHPStan level 10 holds return
types. Its reason and the typed-startup/global-exception policy are recorded in the XML.

The taint pass also follows a custom kind, `client_upload` (#199). ignibyte/aic-gates' stub
`psalm-client-upload.phpstub`, loaded through `psalm-stubs.xml`, makes an upload's
`getClientFilename()` and `getClientMediaType()` its sources. Every framework write an app
calls is a sink: `Database`'s statements and parameters, `EntityStore` and `EntityChanges`
values, `Session::set()`, the storage keys of `PublicFiles` and `PrivateFiles`, a
download's media type and name, a `Notification`, a queued job's values and mail. A flow
from one to the other is `TaintedCustom`, and nothing escapes it.

## The rules every gate shares

- **No baselines and no suppressions.** A finding is fixed in the source. No baseline file, no
  `@phpstan-ignore`, `@psalm-suppress`, `@phpcs:ignore` or `@phpmd` annotation, no lowered
  threshold, no path excluded to hide a finding. gate:5 refuses the files and settings that would
  hide one.
- **A false positive is a shape problem.** When a tool misreads correct code, reshape the code
  into a form the tool reads; never silence the tool.
- **A deferral is not a pass.** A gate that cannot run in full (no database, a missing tool)
  defers and says why, and the summary names it. Nothing deferred counts as checked.

## Every gate

Gates marked *AIC only* check the framework's own repository and do not run in an app.

| # | Gate | What it checks | Usual fix |
|---|---|---|---|
| 0 | composer audit | the installed packages against the advisory database, and each [worker](workers.md)'s lock | update the package |
| 1 | composer-normalize | `composer.json` in canonical order, and each worker's | `composer normalize` |
| 2 | require allow-list | runtime `require` holds only `php`, `ext-*`, `psr/*` and `ignibyte/aic-framework` | move a tool to `require-dev`; write the helper instead of requiring a framework |
| 3 | require-checker | every symbol runtime code uses comes from a declared require | declare the extension or package |
| 4 | composer-unused | no required package goes unused | drop the require |
| 5 | no baselines | no baseline files, no ignored errors, no suppression levels | fix the finding the baseline hid |
| 6 | Pint | PSR-12 and the house style | `vendor/bin/pint` on the file (never on a template) |
| 7 | Rector | PHP 8.5 idioms, dead code, type coverage, naming (dry run) | `vendor/bin/rector process` on the file, then read the change |
| 8 | PHPStan | level 10 with the strict sets, 100% type coverage, cognitive complexity, dead code, AIC's own rules | type the code; split a method; remove what nothing calls |
| 9 | phpat | the architecture rules: kinds, sealed responses, a worker holding Jobs only, rendering, and no app class but the generated wiring depends on the raw `Database` | move the dependency or the class; read tables through the entity API, the database's own state through `DatabaseStatus` |
| 10 | PHPMD | every ruleset: methods up to 30 lines, classes up to 300, 15 methods, coupling 15; each run with a fresh PDepend cache of its own (#256) | split the class or the method |
| 11 | PHPCS | PSR-12 and slevomat, lines up to 140 | `vendor/bin/phpcbf` on the file (never on a template) |
| 12 | Deptrac | the layer ladder in every namespace (see [systems.md](systems.md#the-layer-ladder)); a worker uses only the framework and the libraries in no other layer, and nothing else uses either | move the class to the right layer, or depend on a contract |
| 13 | Psalm | full ordinary error level 1, then full taint analysis; unused code | type the value; validate input before it reaches a sink |
| 14 | phpcpd | no copy-paste of 4 lines or 50 tokens | extract the shared part |
| 15 | semgrep | the house ruleset: no env outside config, no static state, no singletons, no eval, no `mixed` in generics, no positional Tessera path (`content/c0`, `Panel.1`) in modules, themes or browser tests, the profiler built only in `bootstrap/serve.php` and never recording a bound value | restructure; state lives in wired objects; anchor the component and target `@NAME` |
| 16 | no dynamic require | no `require` or `include` of a computed path in runtime code | use a literal path or the build |
| 17 | gitleaks | no secrets in the history | remove the secret and rotate it |
| 18 | shellcheck | every shell script, at warning level | fix the script |
| 19 | documentation | no `(TODO)` or `(WIP)` markers and no dead relative links in Markdown | write the page or fix the link |
| 20 | captainhook | the git hooks are installed | `composer install` |
| 21 | native | every runtime class compiles, links, runs and matches PHP under elephc | reshape the class into a form elephc compiles; report a compiler defect |
| 22 | pipeline docs | *AIC only*: its own process documents | not run in an app |
| 23 | native site | the app compiled with `elephc --web` answers each step as the PHP app does, a step reaches every GET route in `build/surface.json`, every kept browser test in `tests/browser/` passes on the compiled site, each `profiled` step records the same profile on both sites, and every HTML answer passes the HTML lint: no inline style or script, each `id` once, an `alt` on every `<img>`, no HTML5 parser error on a full document | find the step that differs and the class behind it; add a step for an unreached route; fix the markup in the template that writes it |
| 24 | build outputs | everything under `build/` (the generated wiring and templates, `build/assets/`, the manifests), each worker's `src/Generated/` and the wiki match what the build writes | `composer run build` |
| 25 | templates | the theme's `*.phtml` files and the atoms use the grammar and the HTML lint (see [templates.md](templates.md#markup-and-whitespace)); a template anywhere else, or an unsupported source, fails | move the logic into the component's props; style through a class in the theme's stylesheet, script from a script file |
| 26 | module boundaries | kind folders, the 15-file cap, exports and requires, no cycles, no component, template or asset in a module, nothing outside `modules/` but the shell and the theme's classes; each table belongs to the module whose migration creates it, and an entity type or an alteration names only its module's tables, as literals; a migration names a table in a foreign key or SQL only after the version that creates it | move the class (a component to the theme), export it, require the module, or split the module; reach another module's table through its exported repository; give a migration a later version than the one creating the table it names |
| 27 | raw html | every `RawHtml` use is listed, matches its grant in `config/raw-html.php`, and sits in a theme component | use a component; or grant the theme component's use with its reason |
| 28 | house rules | *AIC only*: the workflow's shipped rules bite on their probes | not run in an app |
| 29 | architecture docs | *AIC only*: these pages state what the code has | not run in an app |
| 30 | suite files | root configs match the stubs, composer scripts/plugins match the suite, and custom PHPCS/PHPMD XML matches its writers | `vendor/bin/aic-gate init` for root stubs; rebuild or reinstall a stale package |
| 31 | make scaffold | *AIC only*: `modules/scaffold/`, `workers/scaffold/` (but its generated jobs) and their theme files are what the thirty-nine `bin/aic make:*` lines make, byte for byte, and `make:module` prints the lines the build asks for | not run in an app |
| 32 | module markup | no file under `modules/` holds HTML: no template or markup file, no inline output, no tag, markup declaration or character reference in a literal or text file, no HTML function; any `<` in a controller; no XML as text: an `<?` declaration, a `</name>` or a `<name/>` of any name (#233) | move the markup into a theme component, XML into an `XmlDocument`; write a usage placeholder as `{name}` |
| 33 | app scaffolds | every kind under `scaffolds/`, the app's and the workflow package's, loads, starts from a kind, names every file in its folder and fills every placeholder (each census rule proven on a planted fixture first); each kind, made with its probe values in a copy of the project (in `site`, else the first module), passes gates 6 to 16, 21, 24 to 27 and 32 there; an unchanged kind is cached | fix the scaffold the finding names; when the project fails the same gate on its own, fix the project first |

## The gates that need more than PHP

- **gate:33** copies the project (what git lists, `vendor/`, `tools/` and the analysers' caches,
  cloned cheaply on a copy-on-write disk), makes each scaffold there, builds, and runs the gates that
  read module code, so a kind's first check takes a couple of minutes. It records each kind that
  passed by the hash of its folder in `.native-gate/scaffold-cache.txt`; a scaffold edit makes it
  run again. It defers when `ignibyte/aic-workflow` is not installed (#300).

- **gate:21** compiles each runtime class with its dependencies under elephc, runs it, and compares
  the output with PHP's. A class whose files and toolchain are unchanged since its last green run
  is reported cached. When elephc rejects legal PHP, first reshape the code (typed properties and
  returns, small value objects, no runtime reflection on dynamic names); legal PHP elephc still
  gets wrong is a compiler defect to report to AIC.
- **gate:23** builds the whole app natively, serves it beside the PHP app, and replays a script of
  requests against both: status, content type, location, body and the `Tessera-*`, `Vary` and
  `Cache-Control` headers must match (#173). It also lints every
  HTML body the PHP app answers with, as sent (#170), and fails on any GET route of
  `build/surface.json` that no step reaches (#171): a GET step expecting a status below 400 whose path,
  as sent and without its query, the router would match. Every route opens a Postgres session, so when
  the database does not answer the gate defers as a whole, the lint with it.
- **gate:24** runs the build in check mode. A stale file means the build was not run after a change.

## Templates and the class tools

The class tools (Pint, Rector, PHPStan, PHPMD, PHPCS, Deptrac) read `*.php` files only, so every
`*.phtml` template is outside them; gate:25 checks the authored templates instead. Psalm follows
each lookup's literal `require` into the generated template it names and checks it there; the
native gate compiles each lookup with its templates. Never pass a template to Pint or phpcbf.

The required architecture set also includes [rendering.md](rendering.md), [templates.md](templates.md),
[tessera.md](tessera.md), [security.md](security.md), [native.md](native.md) and
[workflow.md](workflow.md). Gate:29 requires all twelve pages and their README links, and compares
the new tables with public method names, string constants, enum cases and actual development
command registrations. These inventories do not mechanically verify every prose claim.
