# Moving from this bundle to the Sulu 3.1 text editor configs

Sulu 3.1 ships configurable text editor configs in core ([sulu/sulu#9091](https://github.com/sulu/sulu/pull/9091)).
This bundle does not support Sulu 3.1: when you upgrade, you replace it with the core feature.

Your content is not converted and stays exactly as it is in the database. The risk is elsewhere: in Sulu 3.1,
CKEditor removes any markup its config does not allow **as soon as an editor changes the field and saves it**.
Nothing is lost on the website until then, which is why the checks below come before the upgrade.

This guide follows one order, do not skip or swap the steps:

1. [Back up the database](#1-back-up-the-database)
2. [Audit the stored content](#2-audit-the-stored-content-on-sulu-30) (on Sulu 3.0, with the bundle still installed)
3. [Translate the configuration](#3-translate-the-configuration)
4. [Add the CKEditor plugins the core does not ship](#4-add-the-ckeditor-plugins-the-core-does-not-ship)
5. [Remove the bundle and upgrade Sulu](#5-remove-the-bundle-and-upgrade-sulu)
6. [Check the editors in the admin](#6-check-the-editors-in-the-admin)

## Before you start

- **Supported path: Sulu 3.0 with bundle 2.3 or later, to Sulu 3.1.** This path was tested with pages, snippets and
  articles, including internal links. On Sulu 2.6, first upgrade to Sulu 3.0 and keep the bundle (follow Sulu's own
  upgrade guide), then follow this one. Going straight from 2.6 to 3.1 is not covered.
- Sulu 3.1 requires **PHP 8.4**.

> [!WARNING]
> **Composer may install a bundle version that does not work on Sulu 3.1.** With a constraint such as
> `"akawaka/sulu-multi-ckeditor-bundle": "^2.0"`, requiring `sulu/sulu` 3.1 does not fail: Composer silently
> downgrades the bundle to 2.1.0, which is not compatible with Sulu 3.1. Always remove the bundle
> (step 5) **before** you require Sulu 3.1, and check that `composer.lock` no longer lists it.

## 1. Back up the database

Back up the database before you change anything. If something goes wrong later, it is the only way back to the
content as it was.

## 2. Audit the stored content (on Sulu 3.0)

This step needs Sulu 3.0 with bundle 2.3 or later, and must run before step 5: removing the bundle also removes the
command.

The bundle stored whatever its CKEditor produced, with every plugin loaded, even when the toolbar did not offer it:
pasted content can hold underline, alignment or quotes in a field whose toolbar has none of them. Only the stored
content tells what each config must keep. Run:

```bash
php bin/adminconsole akawaka:multi-text-editor:audit
```

The command reads every page, snippet and article, in every locale, draft and published, including older versions
that can still be restored from the admin. It also looks inside sections, blocks and global blocks. Core
`text_editor` fields are checked too: in Sulu 3.1 they use the `default` config, which you may restrict in step 3.

For each config name, it lists:

- the keys the stored content needs, where they are used, and whether the Sulu core provides them or they need a
  CKEditor plugin (step 4);
- markup without any Sulu 3.1 key, such as `<img>` or a `class` attribute: CKEditor removes it when the field is
  edited, whatever the config. Clean it up now if you need to keep it in another form;
- a minimal Sulu 3.1 configuration that keeps all the stored content.

Then write your planned configuration (step 3) in a file that Sulu 3.0 does **not** load, for example
`text_editor.sulu31.yaml` at the project root (Sulu 3.0 rejects the `sulu_admin.text_editor` key), and check it:

```bash
php bin/adminconsole akawaka:multi-text-editor:audit --target=text_editor.sulu31.yaml
```

The command takes into account that Sulu 3.1 merges your `default` and `mini` blocks into the configs it ships.
Fix the file and run it again until it ends with **"The planned configuration keeps all the stored markup."**

| Exit code | Meaning |
|-----------|---------|
| `0` | Nothing would be lost. |
| `1` | A config, tag or attribute is missing, some markup has no Sulu 3.1 key, or a content uses a template that no longer exists. |
| `2` | The `--target` file cannot be read. |

The command cannot see the admin JavaScript: it tells which keys need a plugin, not whether the plugin is
registered. Step 6 covers that.

## 3. Translate the configuration

The YAML moves from `akawaka_sulu_multi_text_editor.configs` to `sulu_admin.text_editor.configs`. Keep the
config names: templates keep their `<param name="config" value="..."/>`.

Translate from the **`toolbar`** of each bundle config, not from its `tags`: in the bundle, `tags` only filtered the
heading levels, every other feature came from the toolbar.

| Bundle toolbar item | Sulu 3.1 key | Provided by |
|---------------------|--------------|-------------|
| `heading` | `h1` … `h6`, see below | core |
| `bold` | `tags.strong` | core |
| `italic` | `tags.i` (not `em`) | core |
| `underline` | `tags.u` | core |
| `strikethrough` | `tags.s` | core |
| `subscript` / `superscript` | `tags.sub` / `tags.sup` | core |
| `code` | `tags.code` | core |
| `externalLink`, `internalLink` | `tags.a` (both kinds of links) | core |
| `bulletedlist` / `numberedlist` | `tags.ul` / `tags.ol` | core |
| `insertTable` | `tags.table` | core |
| `alignment` | `attributes.style` | core |
| `blockQuote` | `tags.blockquote` | plugin, step 4 |
| `horizontalLine` | `tags.hr` | plugin, step 4 |
| `codeBlock` | `tags.pre` | plugin, step 4 |
| `fontSize` | `tags.font-size` | plugin, step 4 |
| `fontColor` | `tags.font-color` | plugin, step 4 |
| `fontFamily` | `tags.font-family` | plugin, step 4 |
| `fontBackgroundColor` | `tags.font-background-color` | plugin, step 4 |
| `\|`, `undo`, `redo`, `indent`, `outdent` | nothing | |

Rules to follow:

- **Headings:** the bundle enabled `h2` to `h6` unless set to `false`, even when the YAML did not list them, and
  only offered `h1` when the template also had a `formats` param including it. List the levels explicitly.
- **`default` is merged:** Sulu 3.1 ships a `default` config (`h2`-`h6`, `strong`, `i`, `u`, `s`, `sub`, `sup`, `ul`,
  `ol`, `a`, `table`, `code`, plus the `style` and `lang` attributes) and a `mini` config (`a`, `strong`, `i`,
  with `enter_mode: br`). A project block with the same name is merged into it: set every key you do not want to
  `false`. Other config names start empty.
- **`default` also drives the core `text_editor` fields** that have no `config` param. If you restrict it, the audit
  tells whether their content needs the keys you remove.
- **`lang`** (marking a part of the text as another language) is new in Sulu 3.1: the bundle never offered it.

The README examples translate to:

```yaml
# config/packages/sulu_admin.yaml, or text_editor.sulu31.yaml while you are on Sulu 3.0
sulu_admin:
    text_editor:
        configs:
            # Merged into the shipped "default": switch off what the bundle config did not offer
            default:
                tags: {h2: true, h3: true, h4: true, h5: true, h6: true, u: false, s: false, sub: false, sup: false, code: false}
                attributes: {style: false, lang: false}
            minimal:
                tags: {strong: true, i: true, a: true, ol: true}
            rich:
                tags:
                    h2: true
                    h3: true
                    h4: true
                    h5: true
                    strong: true
                    i: true
                    u: true
                    s: true
                    sub: true
                    sup: true
                    a: true
                    ul: true
                    ol: true
                    table: true
                    blockquote: true
                    pre: true
                    hr: true
                    font-size: true
                    font-color: true
```

These keys come from the toolbars only. Add what the audit reports for your content, then check the file with
`--target` (step 2).

## 4. Add the CKEditor plugins the core does not ship

Sulu 3.1 has no key for block quotes, horizontal lines, code blocks and fonts. Enabling such a key in the YAML does
nothing on its own: you register the CKEditor plugin under the same key, and Sulu loads it only for the configs
that enable it. Use exactly the key names of step 3, they are the ones the audit prints.

Add the CKEditor packages to `assets/admin/package.json`, with the CKEditor version of your Sulu release
(49.3.1 for Sulu 3.1.0; all CKEditor packages must have the same version):

```json
{
    "dependencies": {
        "@ckeditor/ckeditor5-block-quote": "^49.3.1",
        "@ckeditor/ckeditor5-code-block": "^49.3.1",
        "@ckeditor/ckeditor5-font": "^49.3.1",
        "@ckeditor/ckeditor5-horizontal-line": "^49.3.1"
    }
}
```

Register the plugins in `assets/admin/app.js`, keeping only the ones your configs use:

```javascript
import {ckeditorConfigRegistry, ckeditorPluginRegistry} from 'sulu-admin-bundle/containers';
import {BlockQuote} from '@ckeditor/ckeditor5-block-quote';
import {CodeBlock} from '@ckeditor/ckeditor5-code-block';
import {FontBackgroundColor, FontColor, FontFamily, FontSize} from '@ckeditor/ckeditor5-font';
import {HorizontalLine} from '@ckeditor/ckeditor5-horizontal-line';
import '@ckeditor/ckeditor5-block-quote/dist/index.css';
import '@ckeditor/ckeditor5-code-block/dist/index.css';
import '@ckeditor/ckeditor5-font/dist/index.css';
import '@ckeditor/ckeditor5-horizontal-line/dist/index.css';

// Loads the plugin and adds its button only for the configs that enable the key.
const register = (key, plugin, toolbarItem) => {
    ckeditorPluginRegistry.add(plugin, key);
    ckeditorConfigRegistry.add((config) => ({toolbar: [...config.toolbar, toolbarItem]}), key);
};

register('blockquote', BlockQuote, 'blockQuote');
register('hr', HorizontalLine, 'horizontalLine');
register('pre', CodeBlock, 'codeBlock');
register('font-size', FontSize, 'fontSize');
register('font-color', FontColor, 'fontColor');
register('font-family', FontFamily, 'fontFamily');
register('font-background-color', FontBackgroundColor, 'fontBackgroundColor');
```

The plugins keep their default options, as the bundle did, so the stored sizes, colors and font families stay
readable. The bundle only changed the colors offered in the `fontColor` palette; add a `fontColor.colors` option
in the config callback if you want the same palette.

## 5. Remove the bundle and upgrade Sulu

1. Remove the bundle before requiring Sulu 3.1 (see the warning above):

   ```bash
   composer remove akawaka/sulu-multi-ckeditor-bundle --no-scripts
   ```

2. Remove `Akawaka\SuluMultiCKEditorBundle\MultiEditorBundle::class` from `config/bundles.php` and delete
   `config/packages/akawaka_sulu_multi_text_editor.yaml`.
3. In `assets/admin/app.js`, remove `import 'sulu-multi-ckeditor-bundle';`. In `assets/admin/package.json`, remove
   the `sulu-multi-ckeditor-bundle` dependency.
4. In your templates, replace `type="configurable_text_editor"` with `type="text_editor"` and keep the `config`
   param:

   ```bash
   grep -rl 'configurable_text_editor' config/templates | xargs sed -i 's/type="configurable_text_editor"/type="text_editor"/'
   ```

   Remove the `strip_p_tags` params: the bundle documented this param but never read it, so it had no effect.
   Do not replace it with `enter_mode: br`: that mode writes line breaks instead of paragraphs and refuses headings,
   lists and tables. It is a different behaviour, not an equivalent.
5. Upgrade Sulu to 3.1 following Sulu's upgrade guide, including the database schema changes.
6. Move the checked configuration of step 2 into `config/packages/`, then rebuild the admin:

   ```bash
   php bin/adminconsole sulu:admin:update-build
   ```

## 6. Check the editors in the admin

- **Every plugin is registered.** Open a field of each config and check that each button you expect is in the
  toolbar: block quote, horizontal line, code block, font size, font color, font family, background color. When the
  toolbar is full, the last buttons are under "Show more items" (⋮). A key enabled in the YAML without its plugin
  shows no button, and its markup is removed when the field is saved.
- **The content is unchanged.** Open a few of the contents the audit listed and check that the editor shows them
  exactly as on the website, before saving anything. CKEditor may rewrite some values without changing the result, for
  example `hsl(0, 75%, 60%)` becomes `hsl(0,75%,60%)`.

## What changes for editors

- The toolbar is built from the enabled keys: its order and separators are no longer configurable (Sulu confirmed
  this is by design).
- Each feature is either enabled in a config or removed from its content when edited: there is no longer a hidden
  set of plugins that kept pasted markup the toolbar did not offer.
