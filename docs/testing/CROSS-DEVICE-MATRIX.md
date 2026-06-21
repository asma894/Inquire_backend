# Cross-Device Test Matrix (Android only — iOS out of scope)

> Run the key parcours on at least two Android form factors. Use real devices if
> available, otherwise Android emulators with different screen sizes.
> Fill pass/fail and note any layout issues.

## Devices under test

| Slot | Device / Emulator | Android version | Screen | Type |
|------|-------------------|-----------------|--------|------|
| D-A | e.g. Pixel 4a (emulator) | API 33 | 5.8" | Phone (small) |
| D-B | e.g. Pixel Tablet / Pixel 7 Pro | API 34 | 11" / 6.7" | Tablet / large phone |

## Results

| Scenario | D-A (small) | D-B (large) | Notes |
|----------|-------------|-------------|-------|
| App launches / splash | ☐ pass / ☐ fail | ☐ pass / ☐ fail | |
| E1 Login → Home → Logout | ☐ pass / ☐ fail | ☐ pass / ☐ fail | |
| Home stats layout | ☐ pass / ☐ fail | ☐ pass / ☐ fail | check no overflow |
| Dataset upload | ☐ pass / ☐ fail | ☐ pass / ☐ fail | |
| Chat screen + AI reply | ☐ pass / ☐ fail | ☐ pass / ☐ fail | |
| Plans / Payment sheet | ☐ pass / ☐ fail | ☐ pass / ☐ fail | |
| PDF export opens | ☐ pass / ☐ fail | ☐ pass / ☐ fail | |

## Deliverable
One screenshot of the SAME screen (e.g. Home) on both devices, side by side, to show
responsive layout. Plus this filled table in the report.
