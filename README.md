# Paragraphs Inline Entity Form Extras

## Introduction

[Paragraphs Inline Entity Form](https://www.drupal.org/project/paragraphs_inline_entity_form)
lets editors embed paragraphs in text fields. This module adds two things:

- **Adoption.** Embedded paragraphs are saved without a parent, so other
  processes can see them as orphans and delete them. When content is saved, this
  module finds the paragraphs in its text and stores them in a field, which
  makes the content their parent.
- **Behaviors.** The forms that add and edit embedded paragraphs get the
  *Content* and *Behavior* tabs of Paragraphs.

## Requirements

- Drupal 11.5 or later, with its Filter and Node modules
- PHP 8.3 or later
- [Paragraphs](https://www.drupal.org/project/paragraphs) 1.23 or later
- [Paragraphs Inline Entity Form](https://www.drupal.org/project/paragraphs_inline_entity_form)
  2.0 or later
- [Entity Embed](https://www.drupal.org/project/entity_embed) 1.9 or later

Sites on Drupal 10 should stay on version 1.

## Installation

Install as you would any custom Drupal module. If this repository is listed in
your project's `composer.json`:

```bash
composer require slattery/paragraphs_inline_entity_form_extras:^3.0
drush pm:install paragraphs_inline_entity_form_extras
```

Uninstalling keeps the *Embedded Carrier Paragraph* type and the fields, because
content uses them. To install the module again, delete them first.

## Updating from version 1

Run the database updates (`drush updatedb`), then export configuration.

- In the default form of content types that adopt paragraphs, the update
  replaces the *Embedded Paragraphs* field with the *Adopted Paragraphs List*.
  With the field in the form, saving content could undo changes made to an
  embedded paragraph while the form was open.
- The embed button is now also hidden in the form for new content if the content
  type does not adopt paragraphs.
- This module no longer needs Entity Form Field Label and Paragraphs Features.
- Code that uses the `paragraphs_inline_entity_form_extras.collector` service
  has to call `adoptParagraphsFromNode()`. Its other methods are protected.

## Configuration

1. Edit a content type at *Structure > Content types*
   (`/admin/structure/types`).
2. In *Embedded Paragraphs*, select *Adopt embedded paragraphs* and save. This
   adds the *Embedded Paragraphs* field.
3. Check that the text format has the *Paragraphs* button, and that its *Display
   embedded entities* filter is enabled. Text in other formats is not searched.
4. Limit the paragraph types that can be embedded in the settings of the embed
   button (`/admin/config/content/embed`). Leave out *Embedded Carrier
   Paragraph*, which is only for internal use.

The *Behavior* tab shows if the paragraph type has behaviors and the user has
the *Edit behavior plugin settings* permission.

Good to know:

- All long text fields of the content are searched, and those of the paragraphs
  and library items in its fields. Paragraphs embedded in the text of an
  embedded paragraph are not found.
- A paragraph stays with the content that adopted it first. If the text is
  copied and the first content is deleted, the paragraph is orphaned.
- A paragraph that is removed from the text stays in the field.
- After clearing *Adopt embedded paragraphs*, the field stays and still adopts
  paragraphs. Delete the field to stop that.
- Only users with the *Administer content* permission see the list of adopted
  paragraphs, when editing content.
- You can show the *Embedded Paragraphs* field in *Manage form display*, but
  saving can then undo changes made in the embed dialog.
- The *Embedded Paragraphs Collector* filter is used by the module itself. There
  is no need to enable it in a text format.

### The carrier paragraph

Paragraphs only shows behaviors for a paragraph in a field. A new embedded
paragraph is therefore put in the field of a second one, the *carrier*
(`paragraphs_ief_carrier`), and the text refers to the carrier. Its template
prints only the paragraph in it. Paragraphs that were embedded before this
module was installed have no carrier: they are adopted, but their form has no
*Behavior* tab.

### Templates

`paragraphs.admin.js` finds the tabs by their markup, so theme overrides of the
two `container--*.html.twig` templates should keep it.

The module does not use the `html--` and `page--` templates by itself. They are
for pages without toolbars, and a theme or module has to suggest them.

With the core Help module installed, see also
`/admin/help/topic/paragraphs_inline_entity_form_extras.embedded_paragraphs`.

## Maintainers

- [slattery](https://github.com/slattery)
