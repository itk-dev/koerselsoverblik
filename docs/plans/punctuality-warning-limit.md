# Read the warning limit of the punctuality from the configuration

**Issue:** not created

See the [rules for plans](README.md#rules).

## Issue text

```markdown
# Read the warning limit of the punctuality from the configuration

## Background

A punctuality measure is green at the target or more, yellow from 70 % and red below 70 %. The
target is in `.env` (`APP_PUNCTUALITY_TARGET`). The limit of 70 % is a constant in
`PunctualityTone`. Thus the transport office cannot see or change it.

## Tasks

- Add `APP_PUNCTUALITY_WARNING_LIMIT=70` to `.env`, next to the target.
- Use the value in `PunctualityTone` in place of the constant.
- Stop with a clear error if the limit is above the target.
- Write the variable in the README, with the other limits.

## Acceptance criteria

- A change of the value in `.env` changes the tones on all pages.
- A limit above the target gives an error, and no page with wrong tones.
```

## Implementation

- `PunctualityTone::fromPercent()` takes the target as an argument. Give it the limit in the same
  way, or make a service that knows both values.
- The callers are `PunctualityPageDto::measuresAtTarget()` and the Twig function
  `punctuality_tone`.

## Open points

None.
