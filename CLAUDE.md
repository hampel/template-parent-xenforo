# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Template Parent is a XenForo add-on (`Hampel/TemplateParent`) that adds one template variable,
`$xf.reply.templateParent`. The repository root is the add-on directory,
`src/addons/Hampel/TemplateParent/` inside a XenForo install. There are no Composer dependencies,
no options, no phrases, no templates and no test suite: **the add-on is one code event listener that
does the work**, plus a second that declares it has no secrets. The only PHP is `Listener.php` and
`Setup.php`.

## One name for every variant of the forum and thread view

**Core's `$xf.reply.template` names the exact template rendered, which is not stable across
content types.** A thread can render `thread_view` or one of the `thread_view_type_*` templates,
and a forum `forum_view` or a `forum_view_type_*` one, so a template condition or style rule keyed
on `$xf.reply.template` misses the variants. `templateParent` gives each family a single value to
test against.

`Listener::templaterGlobalData()` answers `templater_global_data`, which core fires at the end of
`XF\App::getGlobalTemplateData()` with the `reply` array already built. It sets
`$data['reply']['templateParent']` only when all of these hold:

| the request is | controller | action | value |
|---|---|---|---|
| a forum page | `XF:Forum` | `Forum` | `forum_view` |
| a thread page | `XF:Thread` | `Index` | `thread_view` |

and only on the public app, and only for an `XF\Mvc\Reply\View`. Everywhere else — the forum
list, a redirect, an error, the admin panel — the key is not set at all, so a template should test
it with `$xf.reply.templateParent == 'thread_view'` rather than assume it exists.

### Both controller notations are matched, on purpose

**Which form `getControllerClass()` reports depends on how the request reached the controller, not
only on the XenForo version.** A route names the short form (`XF:Forum`, `XF:Thread`) on 2.2 and
2.3 alike. On 2.3 a controller that reroutes passes `self::class`, which is the expanded name. A
forum page always arrives by a reroute — `ForumController::actionIndex()` calls
`rerouteController(self::class, 'forum')` — so on 2.3 it reports
`XF\Pub\Controller\ForumController`, while a thread page is dispatched straight from its route and
reports `XF:Thread`. Seen on rendered pages on XF 2.3.0 Patch 2 on 2026-11-29.

1.0.1 added the expanded names. **The short forms are needed on 2.3 as well, not only for the 2.2
floor**: raising the floor to 2.3 and dropping them would stop the variable on every thread page.
The expanded thread name is kept for any reroute that reaches the thread page. Removing any of the
four fails silently — the variable just stops appearing, and nothing errors.

## No PHPUnit suite, deliberately — a probe instead

**A suite would cost a Composer tree, a test framework and more packaging than the add-on has
code.** A meaningful test is also awkward: the listener acts only in the public app and writes to
global template data rather than the reply, so it needs a real dispatch and render. The probe under
*Automated* in `TESTING.md` covers the branch that has actually broken — the two controller name
forms — with real XenForo classes and no dependencies. Run it after any change to the listener and
after an XF upgrade. Revisit the decision if the add-on gains options or more than one listener of
substance.

## No PHPStan, for the same reason

**The add-on is one listener around one condition, so the package would be its whole dev
toolchain** — a Composer tree and a lock to keep current, to analyse code the `TESTING.md` probe
already runs through XenForo itself. Add `hampel/xenforo-phpstan` when the add-on gains a second
class, or logic beyond that condition, or a `composer.json` for any other reason.

## `Setup.php` guards a 2.3-only call

`install()`, `upgrade()` and `uninstall()` do nothing; the listener comes from `_output/`.
`postUpgrade()` calls `enqueuePostUpgradeCleanUp()` only when `\XF::$versionId >= 2030000`, because
that method does not exist on XF 2.2.

## `adminApiRedaction()` declares that there are no secrets

**It answers the `hampel_admin_api_redaction` code event with an empty entry for this add-on's
id.** An add-on that reports a forum's configuration with the secrets removed fires that event, and
shows an add-on's text settings only once the add-on has said which of them are secrets. This one
has no options and reads no `config.php` keys, so the list is empty.

**Revisit it when an option or a `config.php` key is added.** It is not a dependency: on a forum
where nothing defines the event the listener never fires, and nothing goes in `addon.json`'s
`require`.

## No `config` or `validate` commands, deliberately

**The add-on has nothing to report that the forum does not already show.** It has no settings,
nothing runs unattended, and it depends on nothing outside XenForo. Add the commands if it ever
gains a setting, a scheduled task or an external dependency.

## Commands

XF commands run through `cmd.php` at the root of the XenForo install, four levels up from this
directory:

```bash
php ../../../../cmd.php xf-dev:import --addon=Hampel/TemplateParent    # after hand-editing _output/
php ../../../../cmd.php xf-addon:export Hampel/TemplateParent          # DB -> _output/, this add-on only
php ../../../../cmd.php xf:addon-upgrade Hampel/TemplateParent         # after a version bump
php ../../../../cmd.php xf-addon:build-release Hampel/TemplateParent   # release zip into _releases/
```

**Never run `xf-dev:export`** — its `--addon` defaults to every add-on on the install, and it
overwrites `_output/` from the database. `xf-addon:export` above is the scoped equivalent, and
`build-release` runs it itself.

**Prefer changing a listener's registration in the admin control panel and exporting** over
hand-editing its JSON in `_output/code_event_listeners/`: the hashes in `_metadata.json` must agree
with the files.

The install's `AGENTS.md` covers the `_output/` workflow, version bumps and releases; the
`xenforo-addon-release` and `xenforo-addon-audit` skills, where available, carry the release order
and the full checklist.

## Packaging

**`build.json` moves every root `*.md` to the zip root**, where it is the first thing a downloader
sees. A dev-only root file — `TESTING.md`, this file, `CLAUDE.local.md` — stays out of the release
only if an `rm` in `build.json` deletes it *before* that `mv`; after it, the `rm` matches nothing
and the file ships. `git archive` (GitHub's "Download ZIP") is a separate surface, handled by
`export-ignore` in `.gitattributes`, so a new dev-only file needs adding in both places.

Machine-specific notes go in `CLAUDE.local.md`, which is gitignored; this file carries nothing that
would not hold for any clone.
