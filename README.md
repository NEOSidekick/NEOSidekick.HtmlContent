[![Latest Stable Version](https://poser.pugx.org/neosidekick/htmlcontent/v/stable)](https://packagist.org/packages/codeq/htmlcontent)
[![License](https://poser.pugx.org/neosidekick/htmlcontent/license)](LICENSE)

# HTML Content nodes for Neos CMS

#### The successor of [CodeQ.HtmlWidget](https://github.com/code-q-web-factory/neos-htmlwidget)

Create content nodes with HTML code, e.g. external players, iframe embeds, widgets or inline SVG graphics. Administrators can create and edit those nodes; give other editors the abstract role `NEOSidekick.HtmlContent:Editor` as a parent role.

![An editor adds an HTML element with a countdown script. The Neos backend shows it without running the script, the live website runs it.](Documentation/demo.gif)

## Features

* Validates HTML and prevents the backend from breaking by not rendering broken HTML
* Automatically removes JavaScript code in the backend, to not break the Neos Administration
* Used media assets can be set on the node, so these assets can not be deleted.

### Edit HTML in the inspector

The HTML is edited in the Neos code editor, in the creation dialog and in the inspector. The field "Media assets used" links assets that the HTML refers to, so they cannot be deleted from the media module.

![The HTML of an element opened in the code editor of the Neos inspector](Documentation/backend-code-editor.png)

### JavaScript runs only on the live website

Scripts can break the Neos backend, so the backend renders the HTML without its `<script>` tags and tells the editor why the element looks static.

![In the Neos backend the countdown shows its static fallback and a notice that JavaScript is blocked](Documentation/backend-javascript-notice.png)

On the live website the same element runs its script:

![The live website with the running countdown, an inline SVG chart and a notice box](Documentation/frontend.png)

### Missing closing tags are fixed

HTML with missing closing tags is completed automatically, so it cannot swallow the content after it. The backend tells the editor that something was fixed.

![The Neos backend notice that missing closing tags were added automatically](Documentation/backend-autofix-notice.png)

An older video walkthrough is on [YouTube](https://youtu.be/QLe6tRWsYWQ).

*The development and the public-releases of this package are generously sponsored by [Code Q Web Factory](http://codeq.at).*

## Compatibility

| Package version | Neos version |
|-----------------|--------------|
| 1.x, 2.x        | 8 and older  |
| 3.x             | 9            |

## Installation

NEOSidekick.HtmlContent is available via packagist. Add `"neosidekick/htmlcontent" : "~3.0"` for Neos 9 (`~2.0` for Neos 8) to the require section of the composer.json or run:

```bash
composer require neosidekick/htmlcontent
```

We use semantic-versioning so every breaking change will increase the major-version number.

## Permissions

Only users with the role `NEOSidekick.HtmlContent:Editor` and administrators may create, edit, hide, move and remove HTML content nodes. The role is abstract: add it as a parent role to one of your own roles.

Neos 9 checks edit permissions with subtree tags, not with node types. The package therefore tags every HTML content node with `neosidekick.htmlcontent`, and the privilege target `NEOSidekick.HtmlContent:EditHtmlContent` grants editing of nodes with this tag. A command hook adds the tag to new, copied and translated HTML content nodes, and denies creating them to users without the privilege.

Differences to 2.x:

* Users without the role still see the HTML content element in the insert dialog. Creating it fails with an error, because the Neos 9 UI does not hide disallowed node types yet.
* Nodes that were not created through the content repository, for example after a site import or the migration from Neos 8, are not tagged and not protected. Tag them once with:

```bash
./flow htmlcontent:tagnodes
```

The command tags the nodes in the live workspace. Other workspaces get the tags when they are synchronized. The command hook is registered for the content repository preset `default`. If your content repository uses another preset, register `NEOSidekick\HtmlContent\ContentRepository\HtmlContentCommandHookFactory` under `commandHooks` there.

## Upgrade from 2.x (Neos 8) to 3.x (Neos 9)

1. Still on Neos 8 with 2.x: if your content contains `CodeQ.HtmlContent:Content.Html` nodes, run the node migration of 2.x, which renames them to `NEOSidekick.HtmlContent:Content.Html`: `./flow node:migrate 20240619160000`. 3.x no longer contains this migration.
2. Upgrade to Neos 9 and 3.x and migrate the content.
3. Run `./flow htmlcontent:tagnodes`, so that the HTML content nodes are protected again. Until then, every editor can edit, hide, move and remove the migrated HTML content nodes. Run it again after every later site import.

In the backend preview mode, the HTML content is now rendered like in the frontend, including JavaScript. 2.x removed the JavaScript in every backend mode.

## You want to define your own NodeType or different Fusion?

Just set the NodeType to abstract and do your own thing:
```yaml
'NEOSidekick.HtmlContent:Content.Html':
  abstract: true
```
```yaml
'YOUR.PACKAGE:Content.Html':
  superTypes:
    'NEOSidekick.HtmlContent:Content.Html': true
```

```neosfusion
prototype(YOUR.PACKAGE:Content.Html) < prototype(Neos.Neos:ContentComponent) {
  renderer = afx`
    <div class="container">
      <NEOSidekick.HtmlContent:Content.Html isEditable={false}/>
    </div>
  `
}
```

## License

Licensed under MIT, see [LICENSE](LICENSE)

## Contribution

We will gladly accept contributions. Please send us pull requests.

### Testing

The package contains unit tests to verify the HTML parsing and validation logic.
You can run the tests using PHPUnit.

If you are using ddev (recommended):

```bash
ddev exec bin/phpunit -c Build/BuildEssentials/PhpUnit/UnitTests.xml DistributionPackages/NEOSidekick.HtmlContent/Tests/Unit
```

If you are running it directly:

```bash
bin/phpunit -c Build/BuildEssentials/PhpUnit/UnitTests.xml DistributionPackages/NEOSidekick.HtmlContent/Tests/Unit
```
