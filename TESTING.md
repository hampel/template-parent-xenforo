# Testing Template Parent

What this add-on touches, what breaks quietly, and how each part is checked. There is no PHPUnit
suite, by decision — see `CLAUDE.md`; the probe below is the automated check instead.

## Surfaces

| surface | what it is for |
|---|---|
| listener `templater_global_data` → `Listener::templaterGlobalData()` | sets `$xf.reply.templateParent` to `forum_view` or `thread_view` on the public forum and thread pages |
| listener `hampel_admin_api_redaction` → `Listener::adminApiRedaction()` | declares an empty list of secrets; fires only where an add-on defines the event |
| `Setup::postUpgrade()` | queues XenForo's post-upgrade file clean-up on XF 2.3 and later |

No class extensions, template modifications, options, phrases or templates.

## Fragile points

- **The controller name XenForo reports.** A route gives the short form (`XF:Forum`,
  `XF:Thread`); on XF 2.3 a reroute gives the expanded one, so a 2.3 forum page reports
  `XF\Pub\Controller\ForumController` and a 2.3 thread page reports `XF:Thread`. The listener
  matches both forms for both controllers. If a future XenForo reports a third form, the variable
  stops being set and nothing errors.
- **The action names.** A forum page is `ForumController::actionForum()` and a thread page is
  `ThreadController::actionIndex()`. A rename in core silently disables the matching branch.
- **Only a view reply is tagged.** A redirect, an error or a message page from the same route
  leaves the variable unset, which is intended.

## Automated

Run from the add-on's root. The probe boots the forum four levels up, builds replies by hand and
asks XenForo for its global template data, so the installed listener runs exactly as it does on a
page. Pass `Pub` and then `Admin`; each exits 1 if any case fails.

```bash
for side in Pub Admin; do php -- "$side" <<'EOF'
<?php
$dir = realpath(getcwd() . '/../../../..');
require $dir . '/src/XF.php';
XF::start($dir);
$side = $argv[1];
$app = XF::setupApp("XF\\$side\\App");

$cases = [
	['XF:Forum', 'Forum', 'forum_view'],
	['XF\Pub\Controller\ForumController', 'Forum', 'forum_view'],
	['XF:Thread', 'Index', 'thread_view'],
	['XF\Pub\Controller\ThreadController', 'Index', 'thread_view'],
	['XF:Forum', 'List', null],
	['XF:Thread', 'Reply', null],
	['XF:Member', 'Index', null],
];

$fail = 0;
foreach ($cases AS [$controller, $action, $expected])
{
	if ($side != 'Pub') { $expected = null; }
	$reply = new \XF\Mvc\Reply\View('', 'some_template');
	$reply->setControllerClass($controller);
	$reply->setAction($action);
	$got = $app->getGlobalTemplateData($reply)['reply']['templateParent'] ?? null;
	$fail += $got === $expected ? 0 : 1;
	printf("%-4s %-5s %-36s %-6s %s\n", $got === $expected ? 'ok' : 'FAIL', $side, $controller, $action, var_export($got, true));
}

$redirect = new \XF\Mvc\Reply\Redirect('/');
$redirect->setControllerClass('XF:Thread');
$redirect->setAction('Index');
$got = $app->getGlobalTemplateData($redirect)['reply']['templateParent'] ?? null;
$fail += $got === null ? 0 : 1;
printf("%-4s %-5s redirect from XF:Thread/Index %s\n", $got === null ? 'ok' : 'FAIL', $side, var_export($got, true));

exit($fail ? 1 : 0);
EOF
echo "exit $?"; done
```

**The four `Pub` positives are what make the negatives mean anything.** Every negative also passes
when the add-on is disabled, so read the positives first. The probe has been shown to fail:
removing `XF\Pub\Controller\ForumController` from the listener turns that case to `NULL`.

**The upgrade from the last published release, before each release.** On a fresh forum with
development mode off — on XF 2.3 and on 2.2 — install the published zip, upgrade to the new one by
its zip path, and run the job queue. On 2.2.0 the commands read a zip path as an add-on id and
refuse it, so extract each zip's `upload/` over the forum and install or upgrade by id instead.
Then check:

- the upgrade output says `Importing add-on data`, not `All data imported`;
- no `_output/` exists in the installed add-on;
- on 2.3 a `FileCleanUp` job is queued and runs; on 2.2 none is queued;
- the forum index and `admin.php` render with no PHP error, and `xf_error_log` gains no rows;
- both listeners are installed and active, and the probe above passes on that forum.

`Setup.php` has no version-gated steps, so a schema step cannot fail; this proves the files, the
listeners and the clean-up job arrive as a user receives them.

**A real page, before each release.** The probe proves the data, not a template reading it. On a
fresh XF 2.3 forum with development off and debug on, install the new zip and `Hampel/Seeder`, run
`seeder:run Sample`, and add a template modification to `PAGE_CONTAINER` — on that forum only —
that prints `{$xf.reply.templateParent}` and `{$xf.reply.template}` in an HTML comment before
`</body>`. Fetch every forum, category, search forum and visible thread it seeded as a guest, plus
a few pages that should show nothing, and expect:

- `forum_view` on every forum, whichever `forum_view_type_*` template rendered;
- `thread_view` on every thread, whichever `thread_view_type_*` template rendered, the poll thread
  included;
- nothing on the forum list, a category, a search forum, a member page, what's new, search, help
  and a thread's reply page;
- no new rows in `xf_error_log`, with debug on so a deprecation is not masked.

Run on 2026-11-29 against 1.0.4a1 on XF 2.3.0 Patch 2 and PHP 8.3, with Seeder 1.0.0b14: 14 nodes
and 19 visible threads covering the discussion, poll, article, question and suggestion types, every
page as expected and no error rows.

## Needs a human

- **Whether the grouping is the one a style wants.** The page check proves each page carries the
  value; whether `forum_view` and `thread_view` are the families a style author needs, or another
  page deserves one, is a judgement rather than a check.
