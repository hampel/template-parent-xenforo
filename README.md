# Template Parent for XenForo

Adds a template variable, `$xf.reply.templateParent`, that names the family of the page being
viewed, so a template or style can target every forum or thread page with one test.

By [Simon Hampel](https://xenforo.com/community/members/sim.4264/). More information on the
[resource page](https://xenforo.com/community/resources/template-parent.8077/).

## Requirements

XenForo 2.2.0 or later.

## Usage

`$xf.reply.template` names the exact template rendered, and that varies with the content type —
`thread_view`, `thread_view_type_question`, `forum_view_type_article` and so on.
`$xf.reply.templateParent` is the same for every one of them:

| page | value |
|---|---|
| a forum's thread list | `forum_view` |
| a thread | `thread_view` |

Everywhere else it is not set, so test for the value rather than for its presence:

```html
<xf:if is="$xf.reply.templateParent == 'thread_view'">
    ...
</xf:if>
```
