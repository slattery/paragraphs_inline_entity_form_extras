# PLAN: Drupal 11 / PHP 8.4 upgrade for `paragraphs_inline_entity_form_extras`

> Generated 2026-12-24 from the scans in the workspace's `INPROGRESS/scans/paragraphs_inline_entity_form_extras/` (phpstan level 2 + deprecations, phpcs Drupal/DrupalPractice/PHPCompatibility, rector dry-run, PHP 8.4 lint, Composer resolution and a Kernel install/uninstall smoke test on Drupal 11.5.1; 10.6.24 results are kept for reference only). **Target: Drupal `^11.5` only, released as `v3.0.0`.** This file is a plan only. No code was changed. Overall programme: `INPROGRESS/D11 UPGRADE TRACKER.md`.

## 1. Summary

- **What it does:** UI helpers for paragraph behaviors on embedded paragraphs, finds embedded paragraphs on a node and populates parent information.
- **Size:** ~899 lines of PHP (excluding tests) → **M**
- **Risk:** High
- **Execution wave:** Wave 4 (large / sensitive)

## 2. Current state

| Item | Value |
|---|---|
| `core_version_requirement` | `^9 || ^10` |
| info.yml `version:` | `1.1.0` (becomes `v3.0.0`) |
| Latest git tag | `v1.0.2` |
| composer.json `require` | `{}` |
| info.yml dependencies | `paragraphs_inline_entity_form:paragraphs_inline_entity_form`, `entity_embed:entity_embed` |
| Composer resolve on D11.5 | resolves |
| Composer resolve on D10.6 (reference only) | resolves |
| Install smoke `paragraphs_inline_entity_form_extras` D11.5 / D10.6 (reference) | **FAIL** / FAIL |
| Uncommitted in working tree | none (ignoring `.DS_Store`) |

Smoke-test failures (the harness forces `core_incompatible: FALSE`, so these are code/config problems, not the version constraint; a failure on both cores is pre-existing):

- `paragraphs_inline_entity_form_extras` on D11.5: `Drupal\Core\Config\UnmetDependenciesException: Configuration objects provided by paragraphs_inline_entity_form_extras have unmet dependencies: core.entity_form_display.paragraph.paragraphs_ief_carrier.default (entity_form_field_label, paragraphs_features), core.entity_view_display.paragraph.paragrap`
- `paragraphs_inline_entity_form_extras` on D10.6: `Drupal\Core\Config\UnmetDependenciesException: Configuration objects provided by paragraphs_inline_entity_form_extras have unmet dependencies: core.entity_form_display.paragraph.paragraphs_ief_carrier.default (entity_form_field_label, paragraphs_features), core.entity_view_display.paragraph.paragrap`

## 3. Target

- `core_version_requirement: ^11.5`
- PHP 8.3 and 8.4: no deprecations under `php -l` / PHPCompatibility `testVersion 8.3-`
- phpstan level 2 with deprecation rules: **0 errors** (other than justified ignores)
- phpcs `Drupal,DrupalPractice`: **0 errors**; remaining warnings listed and justified
- info.yml `version: v3.0.0`; released as tag `v3.0.0`
- Installs and uninstalls cleanly on D11.5; existing tests pass
- Drupal 10 is **out of scope**: no `DeprecationHelper` BC wrappers; call the D11 APIs directly
- Hooks may stay procedural; converting to `#[Hook]` classes is optional and not required for 3.0.0

## 4. Blockers

- **Install fails on D10.6 and D11.5** (pre-existing): `config/install` displays depend on `entity_form_field_label` and `paragraphs_features`, neither declared.

## 5. Required changes

### 5.1 `info.yml` and `composer.json`

- [ ] `core_version_requirement: ^11.5`
- [ ] `version: v3.0.0` (set by hand; replaces the tagbump step)
- [ ] Declare `entity_form_field_label:entity_form_field_label` and `paragraphs_features:paragraphs_features`, or move the two `core.entity_*_display.paragraph.paragraphs_ief_carrier.default` files to `config/optional/`. Note: the newest entity_form_field_label (3.x) is `^11` only; 2.1.0 supports `^9.2 || ^10 || ^11`.
- [ ] Also declare `drupal:node`, `drupal:filter`, `paragraphs:paragraphs_library` (code uses them).
- [ ] composer.json `require`: `"drupal/core": "^11.5"`; `"drupal/paragraphs_inline_entity_form": "^2"  (resolved 2.0.0)`; `"drupal/entity_embed": "^1"  (resolved 1.9.0)`; `"php": ">=8.3"`
- [ ] composer.json currently has an empty `require`, so add the entries above (the type stays `drupal-custom-module`).

### 5.2 Deprecations (Drupal core / contrib)

phpstan reports no deprecated API usage.

### 5.3 PHP 8.4

No PHP 8.4 deprecations found by `php -l` (8.4.29), phpstan or PHPCompatibility.

### 5.4 Repo-specific fixes (manual)

- [ ] phpstan `class.notFound` for `Drupal\node\NodeForm/Node/NodeType` (.module:224-248) appears because node is not a declared dependency.
- [ ] `PluginSettingsInterface::getWidgetState()/setWidgetState()/form()` (.module:427-433): these are static/instance methods on `WidgetBase`; type the widget accordingly.
- [ ] `FilterInterface::$status` (src/Service/Collector.php:177): use `$filter->status` via `getConfiguration()['status']`.
- [ ] Rector: 368-line diff in the .module is almost entirely name imports; review carefully.
- [ ] phpcs: 137 errors.

### 5.5 Other phpstan findings

Total **23** at level 2: 0 deprecation, 0 PHP 8.4, 9 unknown class/function or wrong arg count, 10 type-narrowing (undefined method/property on an interface, possibly undefined variable), 1 DI style (`\Drupal` in classes, `new static`), 3 other.

Unknown class/function or wrong argument count (fix all of these):

```
paragraphs_inline_entity_form_extras.module:224:PHPDoc tag @var for variable $form_object contains unknown class Drupal\node\NodeForm. [identifier=class.notFound]
paragraphs_inline_entity_form_extras.module:225:Call to method getOperation() on an unknown class Drupal\node\NodeForm. [identifier=class.notFound]
paragraphs_inline_entity_form_extras.module:231:PHPDoc tag @var for variable $node contains unknown class Drupal\node\Node. [identifier=class.notFound]
paragraphs_inline_entity_form_extras.module:233:Access to property $type on an unknown class Drupal\node\Node. [identifier=class.notFound]
paragraphs_inline_entity_form_extras.module:233:PHPDoc tag @var for variable $type contains unknown class Drupal\node\NodeType. [identifier=class.notFound]
paragraphs_inline_entity_form_extras.module:235:Call to method hasField() on an unknown class Drupal\node\Node. [identifier=class.notFound]
paragraphs_inline_entity_form_extras.module:240:Call to method getThirdPartySettings() on an unknown class Drupal\node\NodeType. [identifier=class.notFound]
paragraphs_inline_entity_form_extras.module:248:Call to method get() on an unknown class Drupal\node\Node. [identifier=class.notFound]
src/Service/Collector.php:191:Method Drupal\filter\Plugin\FilterInterface::process() invoked with 1 parameter, 2 required. [identifier=arguments.count]
```

- [ ] Fix type-narrowing findings with `instanceof` guards or `@var` tags; don't widen signatures.
- [ ] DI-style findings (`\Drupal` calls in classes, `new static()`): inject services where cheap, otherwise accept and list in `phpstan.neon` ignoreErrors with a reason.

### 5.6 Coding standards (phpcs)

**137 errors, 41 warnings**; phpcbf can fix **105** automatically. Top sniffs:

| Count | Sniff |
|---:|---|
| 16 | `Drupal.WhiteSpace.EmptyLines.EmptyLines` |
| 15 | `Drupal.Commenting.InlineComment.NoSpaceBefore` |
| 12 | `Drupal.Files.TxtFileLineLength.TooLong` |
| 9 | `Drupal.Classes.FullyQualifiedNamespace.UseStatementMissing` |
| 8 | `Drupal.Files.LineLength.TooLong` |
| 7 | `Squiz.WhiteSpace.FunctionSpacing.After` |
| 7 | `SlevomatCodingStandard.Namespaces.UnusedUses.UnusedUse` |
| 7 | `Drupal.Commenting.InlineComment.NotCapital` |
| 7 | `Drupal.Commenting.InlineComment.InvalidEndChar` |
| 6 | `Drupal.Commenting.FunctionComment.Missing` |

- [ ] Run `phpcbf` first, then fix the rest by hand.
- [ ] `Drupal.InfoFiles.AutoAddedKeys.Version` (if reported) is an **accepted exception**: the `version:` key is kept on purpose (`v3.0.0` now; `tagbump.sh` uses it for later patch releases).
- [ ] `Drupal.Files.TxtFileLineLength` hits in `.md` files are low priority; wrap README/docs at 80 chars when convenient.

### 5.7 Rector (dry run)

Would change **3** file(s): `paragraphs_inline_entity_form_extras.module:368`, `src/Plugin/Filter/EmbeddedParagraphsCollector.php:4`, `src/Service/Collector.php:2`.
Rules applied: name imports only (no deprecation rules).

- [ ] Apply with the shared config (D11.5 minimum, 11.1–11.4 breaking sets on, BC wrappers off), then review every hunk.

## 6. Verification

Run from the harness root (`~/d11-harness`); the shared configs live in the workspace's `INPROGRESS/qa/`.

```bash
/workspace/INPROGRESS/qa/scan.sh paragraphs_inline_entity_form_extras     # re-runs lint, phpstan, phpcs, rector into INPROGRESS/scans/paragraphs_inline_entity_form_extras/
/opt/qa/stan/vendor/bin/phpstan analyse -c /workspace/INPROGRESS/qa/phpstan.neon --autoload-file vendor/autoload.php web/modules/custom/paragraphs_inline_entity_form_extras
/opt/qa/coder/vendor/bin/phpcs --standard=/workspace/INPROGRESS/qa/phpcs.xml /workspace/paragraphs_inline_entity_form_extras
SMOKE_MODULES=paragraphs_inline_entity_form_extras vendor/bin/phpunit -c phpunit.xml web/modules/smoke_harness/tests
```

- [ ] phpstan: 0 errors; phpcs: 0 errors; `php -l` clean on 8.4
- [ ] Composer resolves `slattery/paragraphs_inline_entity_form_extras:dev-d11` in the D11 harness
- [ ] Smoke install/uninstall passes on D11.5
- [ ] Manual check: Embed a paragraph in a node body via entity_embed, edit via IEF, and confirm behaviour settings propagate to the parent.

Harness caveat: the container's SQLite is 3.40.1, below D11's 3.45 minimum, so the D11 harness has a **harness-only** patch to `SQLITE_MINIMUM_VERSION`. Do the final manual check on a real D11 site (MySQL/MariaDB).

## 7. Release

1. Do the code changes above on this `d11` branch (this PLAN.md is its first commit), including `version: v3.0.0` in info.yml.
2. From the host: `git push -u origin d11`, open a PR against `main`, review, and merge.
3. **Do not run `tagbump.sh` for this release** (it only bumps the patch number). Tag by hand on `main` after the merge: `git tag -a v3.0.0 -m "version v3.0.0: Drupal ^11.5" && git push origin v3.0.0`.
4. `tagbump.sh` resumes for later fixes (`v3.0.0` → `v3.0.1`, …). Sites still on Drupal 10 must stay on the v1.0.2 line.
