# Use one word for the run and one for the route in the user interface

**Issue:** [#205](https://github.com/itk-dev/koerselsoverblik/issues/205)

See the [rules for plans](README.md#rules).

## Implementation

- The texts are in `translations/messages+intl-icu.da.yaml`: `punctuality.routes.*`,
  `punctuality.split.title`, `overview.trips.*`, and the keys of the admin pages of the routes.
- Check the templates in `templates/admin/` for texts that are not in the translations.
- Update the functional tests that read the texts.

## Open points

None.
