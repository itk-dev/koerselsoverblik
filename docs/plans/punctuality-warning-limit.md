# Read the warning limit of the punctuality from the configuration

**Issue:** [#203](https://github.com/itk-dev/koerselsoverblik/issues/203)

See the [rules for plans](README.md#rules).

## Implementation

- `PunctualityTone::fromPercent()` takes the target as an argument. Give it the limit in the same
  way, or make a service that knows both values.
- The callers are `PunctualityPageDto::measuresAtTarget()` and the Twig function
  `punctuality_tone`.

## Open points

None.
