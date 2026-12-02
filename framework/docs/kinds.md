# Kinds

Every class in a module is of one kind, and its kind decides the folder it lives in (see
[modules.md](modules.md#folders)). Six kinds are entry points: something outside the app reaches
them, over HTTP, over a WebSocket, from the console or from the queue. The rest are the pieces those entry points are
built from.

## Entry kinds

Each entry kind is one interface with one method, and the method returns one response type. The
response types are sealed: only the shapes in `AIC\Controller\Domain` implement them, so a
controller can answer only in the ways the table lists, and the framework writes the answer.

| Kind | Interface | Method | Answers with | Folder |
|---|---|---|---|---|
| Page | `AIC\Controller\Contracts\Page` | `page(ServerRequestInterface)` | `PageResponse` | `src/Controller/` |
| Api | `AIC\Controller\Contracts\Api` | `api(ServerRequestInterface)` | `ApiResponse` | `src/Controller/` |
| Stream | `AIC\Controller\Contracts\Stream` | `stream(ServerRequestInterface)` | `StreamResponse` | `src/Controller/` |
| Socket | `AIC\Controller\Contracts\Socket` | `socket(SocketFrame)` | `SocketResponse` | `src/Controller/` |
| Command | `AIC\Controller\Contracts\Command` | `command(CommandInput)` | `CommandResponse` | `src/Command/` |
| Job | `AIC\Controller\Contracts\Job` | `run(JobInput)` | `JobResponse` | `src/Job/` |

What holds the kinds:

- gate:9 refuses a class that implements two kinds, an app entry point that is a bare PSR-15
  handler, and a response type implemented outside `AIC\Controller\Domain`.
- gate:8 refuses a controller method that returns anything but its kind's response, and any string
  holding `<` in a module's `src/Controller/`. Helpers go to `src/Service/`.
- gate:26 refuses a kind outside its folder.
- A Page answers a document from `AIC\Controller\Application\PageDocuments`, naming its title and
  optionally a theme layout (`ThemeLayoutName::Focus`); see [rendering.md](rendering.md).
- `composer run build` lists every route, socket and command with its kind in `build/surface.json`, and
  gate:24 fails when that file is stale.

### Page

An HTML answer to a GET, or to a POST, PUT, PATCH or DELETE (#242). Form handlers are Pages too. A Page returns one of:

- `AIC\Controller\Domain\PageDocument`: a whole document, a `Layout` holding components, with a
  status: 200 (the default), 400 for an altered form, 403 for a signed-in user who may not do what
  was asked, 404, 409 for a conflicting write, or 422 for a form shown again with its errors.
- `AIC\Controller\Domain\PageFragments`: some regions of that layout, by target, for a request the
  browser runtime sent; a 422 that redraws a form in place is one.
- `AIC\Controller\Domain\PageRedirect`: a location, which must be a path on this site, and a
  status (303 by default).
- `AIC\Controller\Domain\PageFullVisit`: tells the browser runtime to load a location as a full
  page.
- `AIC\Controller\Domain\ProviderRedirect`: 303 to a configured OpenID Connect provider's
  authorization endpoint, the one redirect that leaves the site; `OidcSignIn::start()` makes it
  (see [security.md](security.md#sign-in-through-a-provider)).
- `AIC\Controller\Domain\PageUnchanged`: a `204`, for a poll of one component whose data has not
  changed; see [tessera.md](tessera.md#markers-and-fragments).

A Page never returns markup. It builds components, puts them in a layout and returns the layout;
the Renderer writes the HTML.

### Api

A JSON or an XML answer. SOAP is not one of them.

- `AIC\Controller\Domain\JsonResponse` takes a `JsonSerializable` and a status.
- `AIC\Controller\Domain\XmlResponse` takes an `XmlDocument` and a status, and answers
  `application/xml; charset=utf-8` with an XML declaration (#233). The document is typed data:
  one root `XmlElement`, each element a name, its `XmlAttribute`s in order, its text and its child
  elements, the text written before the children. A name must be an XML name (letters, digits,
  `.`, `_` and `-`, led by a letter or `_`, with one optional `prefix:`; declare the prefix with an
  `xmlns:prefix` attribute), and text and values may not hold a character XML 1.0 forbids or bytes
  that are not UTF-8; either is refused when the value is made. `XmlDocument` escapes `&`, `<`,
  `>`, `"` and `'` when it writes, and nothing else writes XML: gate:32 refuses XML written as text
  under `modules/`. It is written by hand, not with `XMLWriter`, which would make libxml2 a native
  dependency of every app. The fixture's `/stock.xml` is the stock list as a feed.
- `AIC\Controller\Domain\ApiEvents` takes an `EventSource` and answers Server-Sent Events (#333),
  for a protocol whose POST may answer either, as MCP's does; an event stream a page reads is a
  Stream.

Either answer opts in to revalidation by taking the request it answers as its third argument,
`new XmlResponse($document, 200, $serverRequest)` (#269). A 200 to a GET or HEAD then carries
`ETag: "<SHA-256 of the body>"` and `Cache-Control: private, no-cache`, and a request whose
`If-None-Match` matches that tag (the weak comparison, so a tag a proxy weakened still matches, and
`*`) gets 304 with no body and the same two headers. Another status or method is written as
without it. An answer that does not opt in stays `private, no-store` with no validator, so one that
depends on the session is never revalidated by mistake. There is no `Last-Modified`: an answer made
in memory has no modification time, so `If-Modified-Since` is not read.

### Stream

An answer sent over time or in pieces:

- `AIC\Controller\Domain\EventStream`: Server-Sent Events, pulled one at a time from an
  `AIC\Controller\Contracts\EventSource`. A `ServerEvent` may carry `retry:` (#314), and a comment
  may carry an id, which sets the client's last id with no data.
- An open event stream holds one of the compiled site's PHP children for as long as it lasts, so a
  stream that waits on others' events is a broadcast stream, `AIC\Broadcast\Application\Broadcasts`
  (#314): it ends its connection after a hold and resumes from `Last-Event-ID`, and the site caps how
  many are open at once; see [systems.md](systems.md#10-background-work) and
  [deploy.md](deploy.md).
- `AIC\Controller\Domain\FileDownload`: a file with its media type, download name and the request; it
  answers a `Range` header with 206 or 416. It is validated: a strong `ETag` from the file's
  modification time and size, and `Last-Modified`; `If-None-Match` or `If-Modified-Since` answers 304,
  `If-Match` or `If-Unmodified-Since` 412, and a stale `If-Range` the whole file. Downloads answer
  `Cache-Control: private, no-cache`, so a browser revalidates instead of fetching again.
- `AIC\Controller\Domain\CsvDocument` is not an answer but what an export puts in its file (#209):
  a header and rows as RFC 4180 text, CRLF line ends, a field quoted when it holds a comma, quote,
  CR or LF. A field starting with `=`, `+`, `-`, `@`, a tab or CR gets a leading `'` so a
  spreadsheet never runs it as a formula; a plain number such as `-12` stays a number. A job (or a
  Stream) writes `text()` to a file outside `public/`, through `tempnam()` and `rename()` so a
  download never reads half a file, and a Stream sends it as a `FileDownload`.

### Socket

A two-way connection (#32): a WebSocket a browser opens, held by the socket server, `bin/aic
socket:serve`, never by the site's workers. The manifest routes it as a GET, `->route(RouteMethod::Get,
'/ws/chat', ChatSocket::class, needs: …)`, at a path with no parameter; the build wires it on the
console side, and a proxy in front sends the path's upgrades to the server. The server calls
`socket(SocketFrame)` with each text message a connection sends: its `text`, its `connection` id and
the `user` its session held when it opened. The Socket answers with one of:

- `AIC\Controller\Domain\SocketReply`: messages back to that connection, each a text frame, and,
  when given, the broadcast channels (`AIC\Broadcast\Domain\Channel`) it hears from then on, in
  place of the ones before, so a Socket moves a connection between rooms.
- `AIC\Controller\Domain\SocketClose`: a close code and reason, and the connection ends.

What goes to the other connections is a broadcast: the Socket, a Page, a Job or another process
publishes with `Broadcaster::publish(Channel, data)` (#314), and every connection hearing the channel
gets the data as a text frame, as every open broadcast stream does. A connection opens only when its
`Origin` is the host it was sent to, or one of `AppConfig::$sockets->origins`, and the route's `needs:`
holds for its session's user; a bearer
token is not read. See [systems.md](systems.md#10-background-work) and, for the proxy in front,
[deploy.md](deploy.md#the-socket-server). `bin/aic make:socket <module> <Class> <path>` writes one
that listens and publishes on one channel.

### Command

A console command, run as `bin/aic <name>`. It reads its arguments from `CommandInput` and returns
`AIC\Controller\Domain\CommandResult`: the lines to print and the exit code. The manifest names it
with `->command(`.

### Job

Background work. A job is queued by name with a payload of strings, read through `JobInput`, and
run by `bin/aic queue:work`. It answers with one of `AIC\Controller\Domain\JobDone`,
`AIC\Controller\Domain\JobRetry` (after a delay in seconds, within the attempts it allows, three by
default) or `AIC\Controller\Domain\JobFailed` (with a reason). `bin/aic queue:failed` lists the
failed jobs with their ids, and `bin/aic queue:retry <id>` queues one again (#208). A page that
shows the queue reads it through `AIC\Queue\Application\QueueRecords`, never SQL of its own (#262). A job
queued for an interpreted worker goes on the worker's queue with `PostgresQueue::dispatchTo()`, and the page that
queued it reads its state by id ([workers.md](workers.md#queueing-work-for-a-worker)). A schedule queues a job on a cron cadence. The manifest names it with `->job(`
and a schedule with `->schedule(`.

A command or a job may ask for `AIC\Controller\Application\PageDocuments` and
`AIC\Storage\Application\PageFiles` in its constructor to make a page in the app's theme and keep
it (#265). The console reads the theme from the generated `ConsoleModules` and the app's name from
`config/app.php`, which `bin/aic` passes `ConsoleKernel` after the root; without it, asking for a
page fails with a `LogicException` that says so.

## Other kinds

These are not entry points; each has a contract or a name suffix and a folder of its own.

| Kind | Known by | Folder | What it is |
|---|---|---|---|
| Component | implements `AIC\Component\Contracts\Component` | `themes/<theme>/src/Components/<Name>/` | a piece of a page as data: public readonly props; its template sits in the theme's `components/<Name>/` |
| Block | implements `AIC\Block\Contracts\Block` | `src/Block/` | a component placed in a region by weight and route prefix, on pages that do not build it |
| Middleware | implements `Psr\Http\Server\MiddlewareInterface` | `src/Middleware/` | a PSR-15 step in the stack, at a position the manifest names |
| Migration | implements `AIC\Schema\Contracts\Migration` | `src/Migration/` | one schema change, by version, applied once by `bin/aic migrate` |
| Repository | name ends in `Repository` | `src/Repository/` | reads and writes one entity's table; `make:repository` (#389) |
| Form | name ends in `Form` | `src/Form/` | a form's fields and their checks; `make:form` (#389) |
| McpTool | implements `AIC\Mcp\Contracts\McpTool` | `src/Mcp/` | a tool an agent calls over MCP, with a readonly input and output (#316) |
| McpResource | implements `AIC\Mcp\Contracts\McpResource` | `src/Mcp/` | text an agent reads over MCP, at a URI |
| McpPrompt | implements `AIC\Mcp\Contracts\McpPrompt` | `src/Mcp/` | messages an agent asks for over MCP, from string arguments |
| Enum | is an enum (`UnitEnum`) | `src/Enum/` | a closed set of values, pure or backed; `make:enum` (#319) |
| Exception | is `Throwable` | `src/Exception/` | what the module throws; `make:exception` |
| Interface | is an interface | `src/Contracts/` | what the module's implementations share; `make:interface` |

A class of none of these kinds is plain, and sits in `src/Entity/`, `src/Service/` or
`src/Form/`, or in `src/Mcp/` beside the MCP entries whose values it is ([mcp.md](mcp.md)). A
notification is a value, `AIC\Notification\Contracts\Notification`, built and sent in a Service, not a
kind (#388). Each plain place has a contract gate:8 holds ([modules.md](modules.md#plain-kinds)). A component is the one kind that never sits in a module: it lives in the theme, its
class under `src/Components/<Name>/` and its `*.phtml` under `components/<Name>/`, and the build
escapes the template into `build/generated/templates/`.
See [rendering.md](rendering.md) and [templates.md](templates.md) for the complete page contract.
