# Embed

## Branches

- **8.x-1.x**: the stable branch. Bug fixes and backwards-compatible changes only, including Drupal core compatibility. It supports Drupal 10.6, 11.3 and later, and 12: hooks keep `#[LegacyHook]` shims in `.module` files and Drupal 10 registrations in `*.services.yml`, `EmbedButton` keeps its annotation next to its attribute, and tests keep PHPUnit annotations next to their attributes.
- **2.0.x**: backwards-incompatible changes, such as removing CKEditor 4 support and the APIs deprecated "for removal from embed:2.0.0", or dropping a Drupal core major version that 8.x-1.x still supports. Don't backport these to 8.x-1.x.

## Known dependents

Changes to public APIs (`EmbedTypeBase`, the `EmbedType` plugin type, `DomHelperTrait`, `EmbedCKEditor5PluginBase`) can break these projects: entity_embed, url_embed, paragraphs_entity_embed, views_entity_embed, element_embed, webform_entity_embed, cl_block, entity_embed_extras, entity_embed_permissions, ephoto_dam, md_viewer.

## Merge requests

Merge request titles are [Conventional Commits](https://www.conventionalcommits.org/) with the issue number: `<type>[(<scope>)][!]: #<issue> <description>`, e.g. `fix: #1234567 Prevent duplicate log messages`. The types are `feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `ci`, `build`, `perf` and `revert`. The title becomes the merge commit's first line, and GitLab won't merge a merge request whose title doesn't match.
