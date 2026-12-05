# Workflow

`ignibyte/aic-workflow` is a development package. It installs an app's agent instructions, skills, review
role and guards, then runs the app's work through a durable engine. Runtime framework classes do
not depend on it. Read [conventions.md](conventions.md) and the relevant architecture pages before
planning; use the app's generated `docs/wiki/` for its module inventory.

## Install and start

Install the package through Composer and run `bin/aic workflow:init` from the app root. Review the
installed instructions, settings, hooks and lock, then commit them. Reinitializing updates unedited
managed blocks and preserves edited content according to the installer contract. Configure the
app's typed `config/workflow.php`. Init refuses in the package source repository.

For Codex, run `bin/aic workflow:codex-check` and review every readiness result before starting the
client. The installed adapter must be active, with the configured native seeker role available.
Use the installed start and phase skills. A missing adapter is a readiness failure, not permission
to run without the guard.

`bin/aic workflow:run <ticket>` advances one phase per invocation. `workflow:status` explains the
open run, phase, hold and next action. The engine's phase values are:

| Phase | Work |
|---|---|
| `Phase::Plan = plan` | goal, bounded file/entry-point contract, grounded in current code |
| `Phase::Code = code` | implementation, the browser looks' tests, gate evidence and advisory inspection |
| `Phase::Check = check` | required independent inspection and current evidence |
| `Phase::Complete = complete` | documentation and completion conditions, then archive |

The engine alone writes `var/workflow/`: run.json, append-only events.jsonl, history and gate
evidence in evidence.sqlite. Do not edit those files to skip a hold. A run keeps its identity and
judged source hash through recovery. The engine runs gates itself; an unrelated terminal run is
not the run's evidence.

Planning freezes the spec's criteria, manifest, entry points, decisions and browser items; later
exits hold on a lost row, and the agent adds rows instead of rewriting them. A frozen row that is
wrong is the operator's to fix: `bin/aic workflow:amend "<row>" "<new row>" "<reason>"` from a
terminal swaps that one line in the freeze and in the spec and logs `spec.amended` (#267).

A house rule that refuses what a ticket is for (gate-suite on a ticket that changes gate:23's steps,
or one that removes a module) is the operator's to waive for that run only:
`bin/aic workflow:waive <rule> "<reason>"` from a terminal logs `rule.waived`, and the rule still runs,
but a break passes as waived, its `rule:<id>` row naming the reason and what the rule found (#409).
gate-suite itself holds a removed module's PHPCS root when the run deleted the module (#415).

## Browser looks

A front-end change is looked at with Playwright (#174). When the File Manifest touches a theme (all but the data and text files in its `assets/`),
`tests/browser/`, `config/app.php`, a module's `Block/` or `Form/` or a non-`*Api` controller, the
spec says `browser_testable: Yes` and names each look as a `## Browser Check` item:
`- [ ] tests/browser/<name>.spec.ts — <what it shows>`. Explore with `npx playwright cli`, write the
look as a `@playwright/test` test, run it with `vendor/bin/aic-gate browser --base-url=<site>
<test>`, and tick the item with what you saw. A signed-in test reads `AIC_GATE_LOGIN` and
`AIC_GATE_PASSWORD`. The engine runs every look at check. At complete, end each item after
`saw:` with `— keep` or `— drop`: a kept test is declared and stays, and gate:23 runs it against
the compiled site from then on; a dropped one is deleted.

## Guard, questions and review

The guard checks each write against the phase, exact File Manifest, protected paths, vendor wall
and real filesystem destination. A symlink cannot authorize a write outside the app. Declare a
needed path before editing it. The code index under `var/index/` is engine-owned too. Client hooks
cover supported shell, native patch and connected file operations; unsupported mutation routes
hold rather than assuming an unknown operation is safe.

House rules are frozen when the run begins and judge its actual change. A held rule names the
contract to fix. `workflow:ask` records an operator question; the operator answers from a terminal
with `workflow:answer`. A first word that is a flag asks nothing: `--help` prints the usage and any
other flag is refused (#241). In interactive mode phase advance can require an explicit operator answer;
agentic mode advances under the configured rules. Elapsed time is not an answer.

At inspection-due, dispatch the installed independent seeker role. Use `workflow:seeker-brief` for
the actual bounded review context and `workflow:seeker-report` to file its result. The code phase's
advisory inspection and the check phase's required decision are distinct. A self-review must not be
filed as independent approval. Changed source can make evidence or inspection stale; follow the
engine's next action rather than reusing a verdict for different bytes.

## Code index and scaffolds

Use `code:tree`, `code:search` and `code:refs` to inspect the area before adding or changing a class.
`code:index` refreshes the index; plan grounding rebuilds it and checks the run's recorded queries
against its File Manifest and Entry Points. Query each existing file/class being changed and the
area of a new file. Rows are judged against the run's base commit, as the code phase judges the
change: a run begun on a tree that already holds its work, as after `workflow:reset`, plans on its
spec unchanged, and a file already gone from the tree is looked up by its area or folder (#172). `code:wiki` reads the generated module map. Inspect commands read the build's
surface inventory, rather than scanning runtime objects.

`code:coverage [--json] [--missing]` (#232) lists every framework surface an app can use and the
app files that use each, or `unused`: the `Contracts` interfaces, the kinds' response classes, the
public methods of `ModuleManifest`, the Schema contracts and `EntityQuery`, the catalog atoms, and
each row of the vocabulary table in [tessera.md](tessera.md#vocabulary). The surfaces are found in
the index, so a new contract shows up by itself. A method counts when an app class implements it
or a call reaches it through a receiver whose class the declarations give: a typed parameter or
property, a `new`, a static call, or a fluent chain followed through each method's declared return
class. A call it cannot type does not count, so `unused` can miss a use but never invents one. A
Tessera name counts in an app's PHP and template files and its theme's scripts, a member of the
script API in those scripts alone (#271), and the report shows the ones AIC itself renders. A
comment is no use, and nothing in `config/coverage.php`, where an app may keep a catalog that names
every surface, counts: no name, class or call in it (#273). It is a report: exit 0 whatever is unused. `--missing` lists only the unused, `--json`
answers the `aic.console/1` envelope. `--made` (#302) reports instead, per module and theme, the
files there, how many a scaffold made and how many of those still hold the bytes it wrote.

Make commands create authored files and edit the owning manifest through the same guard. They
record what was made. Declare the exact resulting paths in the open run first, run the build and
keep generated outputs with the authored change. [modules.md](modules.md#generate-theme-files)
covers component, page and theme generation.

Pick a kind from `make:catalog [--json]` (#298): the built-in makes, then the app's own kinds, each
with its usage, the files it writes and when not to use it. An app kind is a folder
`scaffolds/<kind>/`: `<kind>.scaffold.php` returns a `ScaffoldManifest` (its description, typed
arguments, files, manifest edits and probe values) beside `*.tpl` templates that hold only
`{placeholder|filter}` text. `make <kind> <module> <Name> [--<arg>=…]` fills them through the same run
as the built-ins, and the same line always writes the same bytes. When no kind fits, ask: the
operator may approve one (`workflow:answer "scaffold <kind>"`), and only then does
`make:scaffold <kind> --from=<kind>` write it; the guard walls `scaffolds/` otherwise, and the
`scaffolds` row holds a change made without approval (#299). The workflow package's README
states the grammar and every check.

What a make creates while a run is open is recorded twice (#302): the `code.made` event, and a row
per created file in `.aic/made.jsonl`, which is committed with the change: its path, kind, the
hash of the kind's scaffold folder, the hash of the bytes written and the run. Only the engine
writes the ledger; the guard walls `.aic/`, and the `made` row at code, check and complete holds a
ledger that is not its base followed by this run's rows. A run the operator restarted on the same
ticket also counts the rows of the ticket's earlier runs archived unfinished, so the kept work needs
no remaking (#407). An app that wants every new class and
template to come from a scaffold names the shipped house rule `scaffold-only`.

## Command inventory

These are the actual development command registrations, checked against the package. The workflow
probe command is registered but refuses in an installed app: its replay fixtures are source-package
verification tooling. Other commands require their applicable config and open-run state.

| Command | Purpose |
|---|---|
| `Command::code:coverage` | framework surfaces the app uses |
| `Command::code:index` | refresh code index |
| `Command::code:refs` | references to a file or symbol |
| `Command::code:search` | search indexed code |
| `Command::code:tree` | inspect a module or area |
| `Command::code:wiki` | read generated wiki |
| `Command::command:list` | inspect console commands |
| `Command::job:list` | inspect jobs |
| `Command::kind:list` | inspect kinds |
| `Command::make` | make one of the app's own kinds from `scaffolds/<kind>/` (#298) |
| `Command::make:api` | scaffold an Api |
| `Command::make:block` | scaffold a Block |
| `Command::make:catalog` | list every kind, built-in and the app's (#298) |
| `Command::make:client` | scaffold a typed client of one upstream and its reply value (#305) |
| `Command::make:command` | scaffold a Command |
| `Command::make:component` | scaffold declared Component data and template; `--script` adds a mounted module script |
| `Command::make:detail-page` | scaffold one row's detail page, its fields in tabs Tessera swaps in place, over the framework's detail atoms (#341) |
| `Command::make:entity` | scaffold an entity, its repository, migration and list page; `--key=uuid` and every field type (#307); `--existing` over a migrated table (#338); its type in the module's types class (#328) |
| `Command::make:enum` | scaffold an enum in the module's `src/Enum/`, pure or backed (#319) |
| `Command::make:exception` | scaffold a final exception over an SPL root, in `src/Exception/` (#319) |
| `Command::make:export` | scaffold a queued CSV export: the POST page queuing it, its job, its download and a daily prune (#323) |
| `Command::make:form` | scaffold an empty Form in the module's `src/Form/`, its name ending in `Form` (#389) |
| `Command::make:interface` | scaffold an empty interface in the module's `src/Contracts/` (#319) |
| `Command::make:job` | scaffold a Job; with `--worker`, an interpreted worker's Job and, the first time, its runner |
| `Command::make:list-page` | scaffold a filtered, sorted and paged list of a table's rows over the framework's list atoms (#324) |
| `Command::make:layout` | scaffold a named page layout in the theme |
| `Command::make:mcp-prompt` | scaffold an MCP prompt with one argument, and declare the permission it needs (#334) |
| `Command::make:mcp-resource` | scaffold an MCP resource at `<module>://<name>`, and declare the permission it needs (#334) |
| `Command::make:mcp-tool` | scaffold an MCP tool with its input and output, and declare the permission it needs (#316) |
| `Command::make:migration` | scaffold a Migration |
| `Command::make:module` | scaffold a module |
| `Command::make:page` | scaffold a Page and declared component template |
| `Command::make:page-action` | scaffold a page's POST action: one call, the region in place or 303, the form again as 422 (#322) |
| `Command::make:policy` | scaffold an entity's Policy and declare the permission it asks (#304) |
| `Command::make:relation` | scaffold a many-to-many pivot's migration (#306) and add the pivot and both sides' relations to the module's types class (#328) |
| `Command::make:repository` | scaffold an empty Repository in the module's `src/Repository/` (#389) |
| `Command::make:state` | scaffold a state machine: its enum, its transitions class and its column's migration (#308) |
| `Command::make:seed` | scaffold a seed: a command saving fixed rows through its own repository, updated on a rerun (#320) |
| `Command::make:service` | scaffold an empty Service in the module's `src/Service/` (#389) |
| `Command::make:socket` | scaffold a Socket at a fixed path, listening and publishing on one broadcast channel (#32) |
| `Command::make:scaffold` | start an app kind from an existing one, in a run the operator approved (#299) |
| `Command::make:theme` | scaffold the site's selected theme |
| `Command::make:value` | scaffold a value of promoted public scalar properties in the module's `src/Entity/` (#389) |
| `Command::make:webhook` | scaffold a signed webhook: a POST Api queueing its job, the delivery's value and the job (#321) |
| `Command::make:worker` | scaffold an interpreted worker's Composer project under `workers/<name>/` and print the root's lines |
| `Command::module:list` | inspect modules |
| `Command::module:show` | inspect a module's declarations |
| `Command::route:list` | inspect routes |
| `Command::schedule:list` | inspect schedules |
| `Command::schema:import` | one baseline migration per table of a `pg_dump --schema-only`, or a list of what Schema cannot declare and nothing written (#318) |
| `Command::workflow:amend` | operator amendment of one frozen spec row |
| `Command::workflow:answer` | operator response or phase decision |
| `Command::workflow:ask` | record a question hold |
| `Command::workflow:codex-check` | Codex readiness |
| `Command::workflow:init` | install or upgrade managed client files |
| `Command::workflow:logs` | inspect stored gate evidence |
| `Command::workflow:probe` | source-package replay only |
| `Command::workflow:reset` | operator-controlled run reset |
| `Command::workflow:run` | run or resume a phase |
| `Command::workflow:seeker-brief` | obtain the review brief |
| `Command::workflow:seeker-report` | file an actual inspection |
| `Command::workflow:status` | inspect run state |
| `Command::workflow:waive` | operator waiver of one house rule for the open run |

## Evidence and recovery

`bin/aic workflow:logs gate:8` reads full stored output for the open or latest archived run. Select
`gate` for aggregate output, including abnormal execution. Use `--run=...`, `--phase=code`,
`--attempt=1`, `--from-line=1`, `--lines=100` and `--json` to select a precise stored record and
window. Reading diagnostics creates no database, migrates no schema, reruns no gate and does not
establish freshness. Capture provenance and selection completeness are separate; old truncated
output cannot become complete by requesting a larger window.

After a failed or interrupted suite, read its stored diagnostics first, fix the actual prerequisite
or source defect and resume the same run. A deadline or observation timeout does not prove a
process died. Verify the owned handle before restarting it, and reap owned children when execution
really stops. After prerequisite recovery, inspect the bounded brief at the next inspection-due
state. Use reset only for the operator's deliberate reset, never as a routine way around a hold.

Gate:28 checks the shipped house rules against their held/broken controls in the source package;
gate:29 checks these phase and command inventories there. Installed apps run the suite profile
in [gates.md](gates.md), including both full Psalm modes, native classes and the whole-site oracle.
A failure or deferral remains visible until the required evidence is current and passing.
