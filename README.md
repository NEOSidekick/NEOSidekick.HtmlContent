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

## Installation

NEOSidekick.HtmlContent is available via packagist. `"neosidekick/htmlcontent" : "~2.0"` to the require section of the composer.json or run:

```bash
composer require neosidekick/htmlcontent
```

We use semantic-versioning so every breaking change will increase the major-version number.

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

Licensed under the GNU General Public License v3.0 or later, see [LICENSE](LICENSE).

## Contribution

We will gladly accept contributions. Please send us pull requests.

### Testing

The package contains unit tests to verify the HTML parsing and validation logic.
You can run the tests using PHPUnit.

If you are using ddev (recommended):

```bash
ddev exec bin/phpunit -c UnitTests.xml DistributionPackages/NEOSidekick.HtmlContent/Tests/Unit
```

If you are running it directly:

```bash
bin/phpunit -c UnitTests.xml DistributionPackages/NEOSidekick.HtmlContent/Tests/Unit
```
