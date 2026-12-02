# Use one word for the run and one for the route in the user interface

**Issue:** not created

See the [rules for plans](README.md#rules).

## Issue text

```markdown
# Use one word for the run and one for the route in the user interface

## Background

The user interface uses "vognløb" for two things:

- the run, for example "Afsætning pr. vognløb", the activity tile "Vognløb" and the conclusion
  "af vognløbene blev afsluttet til tiden"
- the route, for example the first column of the worst routes, and the admin pages of the routes

The overview calls the booked trips "Personture". The activity page calls the same number
"Bestilte ture".

The bar "Den valgte periode" on the punctuality page shows the last drop-off of each run. Its
title does not tell this, but the bar next to it has the title "Afsætning pr. borger".

## Tasks

- Use "vognløb" only for the run, and "rute" for the route.
- On the punctuality page, give the worst routes the title "De ti ruter med flest forsinkede
  sidste afsætninger" and the column "Rute".
- Use "rute" on the admin pages of the routes.
- Use "Bestilte ture" on the overview, as on the activity page.
- Give the bar "Den valgte periode" the title "Afsætning pr. vognløb".

## Acceptance criteria

- No text in the user interface uses "vognløb" for a route.
- The overview and the activity page use the same label for the booked trips.
```

## Implementation

- The texts are in `translations/messages+intl-icu.da.yaml`: `punctuality.routes.*`,
  `punctuality.split.title`, `overview.trips.*`, and the keys of the admin pages of the routes.
- Check the templates in `templates/admin/` for texts that are not in the translations.
- Update the functional tests that read the texts.

## Open points

None.
