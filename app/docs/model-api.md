# Model API

A schema-driven, generic CRUD + describe API for Eloquent models (`app/src/Api`). One
**schema class per model** is the single source of truth; it drives the describe endpoint,
serialization, deserialization, validation and foreign-key mapping. Adding a model is one class;
no controller or route changes.

## Endpoints

`GET /api/model` returns the **service directory**: an array of `{id, label, uri}` (uri = the
service's `/schema` descriptor). By default only annotation services are listed; add `?all=1` to
include lookups. A schema's visibility is controlled by `isListed()` — `AbstractSchema` defaults to
listed, `AbstractLookupSchema` defaults to hidden, and either can override with `->listed(bool)` or
by overriding `listedByDefault()`.

The per-model operations are all under `/api/model/{key}`, where `{key}` is the schema key. Auth: the `^/api` firewall
(Keycloak bearer, `ROLE_EDITOR`); open in the `dev` environment.

| Method | Path | Operation |
|--------|------|-----------|
| GET | `/api/model/{key}/schema` | describe (always available) |
| GET | `/api/model/{key}` | findAll (`?page=&pageSize=`, legacy `?limit=&offset=`; annotations also `?source_id=`) |
| GET | `/api/model/{key}/{id}` | findOne |
| POST | `/api/model/{key}` | create → 201 |
| PUT | `/api/model/{key}/{id}` | update (full) |
| PATCH | `/api/model/{key}/{id}` | patch (partial) |
| DELETE | `/api/model/{key}/{id}` | delete |

An operation returns 404 unless the schema lists it in `allow(...)`. Writes run in a DB transaction.

Response shapes (crouton external-service contract):

- **findAll** returns the crouton envelope
  `{ data: [ …rows ], request: { count, page, pageSize, totalPages } }`. `pageSize` (or the
  legacy `limit`) enables pagination; when omitted, all matching rows are returned in a single
  page. `count` is the total after filtering.
- **findOne / create / update / patch** return a bare row object matching the resource's columns.
- **delete**, and any error (validation, not-found, failure), use the JSend envelope
  (`{status, data}` / `{status, message, data}`); validation failures return `fail` with a
  `field => [messages]` map.

**Filtering:** annotation schemas accept `?source_id=<text_id>` on findAll, keeping only
annotations whose text selection points at that text (via `applyListFilters()`; the default
implementation on `AbstractSchema` is a no-op, so lookup services ignore it).

## Defining a schema

Extend `AbstractSchema` and implement `configure()` with the fluent helpers. The class is
auto-discovered and registered via the `app.api.schema` tag (the `_instanceof` rule in
`config/services.yaml`) — no manual registration. The `key` must be unique.

```php
namespace App\Api\Schema\Model;

use App\Api\Schema\AbstractSchema;
use App\Model\HandshiftAnnotation;

class HandshiftAnnotationSchema extends AbstractSchema
{
    protected function configure(): void
    {
        $this->key('handshift')
            ->name('Handshift annotation')
            ->model(HandshiftAnnotation::class)
            ->allow(
                self::OP_FIND_ALL, self::OP_FIND_ONE, self::OP_CREATE,
                self::OP_UPDATE, self::OP_PATCH, self::OP_DELETE,
            )
            ->meta(['color' => '#7a8800', 'icon' => 'hand']); // free-form, emitted as "annotation"

        $this->integer('internal_hand_num')->colspan(6);
        $this->string('status')->max(255);
        $this->text('comment');
    }
}
```

`getKey()`/`getFields()` etc. are resolved lazily and cached; `configure()` runs once.

## Scalar fields

`string`, `text`, `integer`, `number`, `boolean`, `date`, and `select` — the field id is the DB
column. Each returns a `ScalarField` for chaining:

| Method | Effect |
|--------|--------|
| `->label(string)` | display label (default: humanized id) |
| `->widget(string)` | override the form widget (must be an allowed type) |
| `->colspan(int)` | layout hint (default 12) |
| `->position(int)` | ordering hint → `fieldInput.position` |
| `->required()` | required on create/PUT |
| `->nullable(bool)` | allow null (default true) |
| `->max(int)` | max string length |

Data type → default widget: `string`→`text`, `text`→`textarea`, `integer`/`number`→`number`,
`boolean`→`boolean`, `date`→`date`. `select(col, $values)` sets the `select` widget and emits the
options under `fieldInput.options.values`. Long text is `type.type: "string"` with a `textarea`
widget. **Allowed `fieldInput.type` values:** `text, textarea, number, boolean, date, select,
autocomplete` — nothing else is valid for the CRUD app.

### Visibility & write control (all field types)

These are **opt-in** and only appear in the output when set:

| Method | Effect |
|--------|--------|
| `->hiddenInTable()` / `->hiddenInForm()` / `->hiddenInView()` | hide the column in that view |
| `->hidden()` | shortcut = all three hidden (still read/written) |
| `->creatable(bool)` | if `false`, the field is ignored on POST (and not required there) |
| `->updatable(bool)` | if `false`, the field is ignored on PUT/PATCH |
| `->readonly()` | serialized on output, never written (neither creatable nor updatable) |
| `->noFieldInput()` | omit the field's `fieldInput` (value is set by another process, not a form) |

`creatable`/`updatable` are **enforced server-side**, not just descriptive: a non-creatable field
is skipped on create; a non-updatable field is skipped on update/patch.

### Name mapping (`exposeAs`)

The exposed API name can differ from the internal source (DB column for scalars, relation method
for relations). `->exposeAs('name')` (any field type) sets the wire key used in the config,
responses and request payloads across **all** operations; the internal source is still used for
reflection, eager loading and reading/writing the model.

```php
$this->integer('internal_hand_num')->exposeAs('handNumber');
$this->relation('scriptType')->exposeAs('script');   // relation method stays 'scriptType'
$this->embed('textSelection', fn ($f) => …)->exposeAs('selection');
// GET/POST/PATCH use handNumber / script / selection; the DB columns / relations are unchanged.
```

Defaults to the source name when not called, so existing schemas are unaffected.

### Custom attributes

- Field level: `->attr(key, value)` / `->extra([...])` merge into the column node;
  `->fieldInputOptions([...])` merge into `fieldInput.options` (e.g. select `values`, `clearable`).
- Root level: on the schema, `->attr(key, value)` / `->extra([...])` merge into the top-level
  config (e.g. `$schema`), and `->kind(string)` sets `kind` (default `custom`). `->meta([...])`
  populates the `annotation` block (`color`, `target`, `allowedLinks`, `allowedChildren`, `isRoot`).

## Relations vs. embedding

Both wrap a `belongsTo`. Choose by **who owns the related row**.

### `relation()` — reference an existing row

The related record is exposed as an `{id, label}` object with an autocomplete widget. **Read**
returns `{id, label}`; **write** accepts `{id, label}` (or a bare id) and stores only the id in
the foreign-key column. The related row is **never modified**. Use for lookups/pick-lists.

```php
$this->relation('scriptType');                 // FK column + related model derived by reflection
$this->relation('sourceText')->labelBy('title'); // related model has no "name" column
$this->relations('abbreviation', 'accentuation', 'slope'); // bulk, all reflection-derived
```

Foreign key, related model and label attribute are inferred from the live `belongsTo`
(`RelationIntrospector`); lookups extending `IdNameModel` use `name` as the label.
Options: `->labelBy(attr)`, `->label()`, `->colspan()`, `->required()`, `->readonly()`,
`->lookup(url)`, `->autowireResource()`/`->noResource()` (see Autowiring), `->object(callable)`.

**Object projection** — by default the object is `{id, label}`. To include more properties of
the related row (e.g. when it has no meaningful label), add a projection. It stays
**reference-only**: the extra properties are serialized on read but ignored on write (only the
id is stored, the related row is never modified). Use this instead of `embed()` when you want a
richer display object but write is by id.

```php
$this->relation('textSelection')
    ->labelBy('text')
    ->object(function (FieldCollector $f): void {
        $f->integer('selection_start');
        $f->integer('selection_end');
        $f->text('text');
    });
// read  -> { "id": 42, "label": "…", "selection_start": …, "selection_end": …, "text": "…" }
// write -> accepts { "id": 42, … } and stores only the FK id
```

### `embed()` — own a related row (upsert)

The related record's **own columns** travel with the parent. On write the child is **upserted
then linked**: it is created (or updated if already linked) and the parent FK is set to point at
it. The sub-schema is declared inline with the same helpers and composes recursively (a sub-field
may itself be a `relation()`).

```php
$this->embed('textSelection', function (FieldCollector $f): void {
    $f->integer('selection_start')->required();
    $f->integer('selection_end')->required();
    $f->text('text');
    $f->relation('sourceText')->labelBy('title'); // nested {id,label} FK inside the child
}, EmbeddedRelationField::MODE_NESTED)->required();
```

**Modes:**

- `MODE_NESTED` (default): the column is an **object** — `type: {type: "object", properties: {…}}`
  where each nested property is a **full column config** (its own `id/label/type/fieldInput`). The
  object property itself carries **no `fieldInput`** (the CRUD app renders object types with its
  own default). Object types (nested embeds, `relation()->object()`) are the only place a column
  omits `fieldInput`.
- `MODE_FLATTENED`: the child's columns are promoted to top-level parent fields (each a normal
  column with its own `fieldInput`).

`embed()` accepts `->exposeAs('selector')` to rename the relation in the API (the real relation
method is still used internally). Inside a `type.properties` map: a **scalar** property uses a bare
`type` string (e.g. `"integer"`); an **object** property keeps the wrapper
`type: {type:"object", properties:{…}}` with its properties inside `type`. Top-level columns always
keep the crouton wrapper (`type: {type: …}`).

**Flattened options** (`EmbeddedRelationField`):

- `->hideLink()` — omit the intermediate FK (e.g. `text_selection_id`) from request/response.
  On PATCH/PUT the existing child is still located via the parent's persisted link.
- `->prefix('textSelection:')` — namespace the promoted keys (e.g. `textSelection:selection_start`)
  to avoid clashes.

```php
$this->embed('textSelection', function (FieldCollector $f): void {
    $f->integer('text_id')->hidden()->required(); // real child column, set programmatically
    $f->integer('selection_start')->required();
    $f->integer('selection_end')->required();
    $f->text('text')->required();
}, EmbeddedRelationField::MODE_FLATTENED)->hideLink();
```

**Rule of thumb:** `relation()` when the row exists elsewhere and you only reference it;
`embed()` when the parent creates/updates the related row as part of its own payload. `embed()`
only fits values that map 1:1 to real columns.

## Validation

Derived from the schema, run with the Symfony validator — no DTOs. Per operation:

- `create` / `PUT`: all `required()` fields must be present and valid.
- `PATCH`: only the fields present in the payload are validated.
- Relations validate the extracted id (`Type` + `FkExists`, i.e. the referenced row must exist).
- Embedded children follow the parent operation (flattened PATCH validates only supplied
  sub-fields).

## Autowiring the autocomplete `resource`

An autocomplete field can point its `resource` at the related model's `/schema` endpoint. Instead
of `->lookup(url)` per relation, enable resolution from the schema registry — at describe time it
finds the schema that exposes the relation's related model and emits
`/api/model/{that-key}/schema`. If no schema exposes that model, `resource` is omitted.

- Schema-wide (with the collector): `->autowireResources(bool $enabled = true, ?array $relations = null)`.
  No array sets the default for all relations; an array targets specific relation names.
- Per relation: `->autowireResource()` / `->noResource()`.
- Precedence: explicit `->lookup(url)` > autowired resource > none.
- Default is off; order-independent (applied at finalization).

```php
$this->autowireResources(true);                 // all relations autowire where a schema exists
$this->autowireResources(true, ['type']);       // only "type"
$this->relations('standardForm', 'type', 'subtype', 'wordclass');
```

## Lookup schemas

Lookup tables (`IdNameModel`: id + `name`) get a base class. A concrete lookup service is just a
key, model and label:

```php
namespace App\Api\Schema\Model\Lookup;

use App\Api\Schema\AbstractLookupSchema;
use App\Model\Lookup\AnnotationTypeLexis;

class AnnotationTypeLexisSchema extends AbstractLookupSchema
{
    protected function lookupKey(): string   { return 'annotation_type_lexis'; }
    protected function lookupModel(): string { return AnnotationTypeLexis::class; }
    protected function lookupName(): string  { return 'Lexis annotation type'; }
}
```

It declares the primary key as a read-only `id` column (via `primaryKey()` — exposed as `id`,
`creatable:false`/`updatable:false`), a required `name` field, and all six operations, and becomes
the autowire target for any relation whose related model is `AnnotationTypeLexis`. `primaryKey()`
is available on any schema to expose the PK as a non-writable `id` column.

## Read / write mapping (summary)

- **Read**: primary key is surfaced as `id`; scalars pass through; `relation()` → `{id, label}`;
  `embed()` nested → object, flattened → promoted columns.
- **Write**: unknown/`readonly` keys are ignored (no mass assignment — attributes are set
  explicitly); `relation()` stores the id; `embed()` upserts the child and links it. Everything
  commits in one transaction.

## Smoke-testing a schema

`app:api:test-schema <key>` runs a full CRUD cycle (create → findOne → findAll → update →
findOne → delete) for a schema, over the in-process service and/or the live HTTP endpoints
(discovered from the schema's `operations`), cleaning up the row afterwards.

```bash
php bin/console app:api:test-schema annotation_type_lexis
# options: --transport=service|http|both (default both)
#          --url=<base>   (default http://127.0.0.1:8000, Symfony's in-container port)
#          --create='{"label":"frederic"}'  --update='{"label":"freddy"}'  --keep
```

## Files

- `app/src/Api/Schema/AbstractSchema.php` — fluent builder base.
- `app/src/Api/Schema/AbstractLookupSchema.php` — base for IdName lookups.
- `app/src/Api/Schema/Field/` — `ScalarField`, `RelationField`, `EmbeddedRelationField`.
- `app/src/Api/Schema/SchemaRegistry.php` — key/model resolution.
- `app/src/Api/Service/ModelService.php` — describe/find/create/update/patch/delete.
- `app/src/Controller/Api/ModelApiController.php` — routes.
- Examples: `app/src/Api/Schema/Model/HandshiftAnnotationSchema.php` (nested embed),
  `LexisAnnotationSchema.php` (flattened embed + autowiring),
  `app/src/Api/Schema/Model/Lookup/` (lookup schemas).
```
