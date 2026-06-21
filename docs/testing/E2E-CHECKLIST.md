# End-to-End (E2E) Test Parcours — AdminView / Inquire

> Manual E2E validation. Run on the Android emulator or a physical device with the
> Flutter app pointed at the API (local `http://10.0.2.2:8000` from emulator, or LAN IP).
> Tick each step, capture the listed screenshots. Two parcours minimum (professor requirement).

---

## E1 — Authentication parcours (REQUIRED)

| # | Step | Expected result | Pass | Screenshot |
|---|------|-----------------|------|------------|
| 1 | Open the app | Splash → login screen | ☐ | — |
| 2 | Enter email of a known user | Field accepts input | ☐ | — |
| 3 | Enter correct password, tap Login | Loading → Home screen | ☐ | **S1** login→home |
| 4 | Observe Home | Stats / datasets visible | ☐ | **S2** home |
| 5 | Open profile / menu | User info shown | ☐ | — |
| 6 | Tap Logout | Returns to login screen | ☐ | **S3** after logout |
| 7 | Try a protected screen after logout | Blocked / redirected to login | ☐ | — |

**Negative check:** wrong password → error message, stays on login. ☐  Screenshot **S4**.

---

## E2 — Commerce parcours (REQUIRED if Stripe demoed; else mark optional)

| # | Step | Expected result | Pass | Screenshot |
|---|------|-----------------|------|------------|
| 1 | Login | Home visible | ☐ | — |
| 2 | Go to Plans / Upgrade | Plan list with prices | ☐ | **S5** plans |
| 3 | Select a paid plan | Stripe Payment Sheet opens | ☐ | **S6** payment sheet |
| 4 | Pay with test card `4242 4242 4242 4242`, any future expiry, any CVC | Success confirmation | ☐ | **S7** success |
| 5 | Return to profile / subscription | Status shows Active / Trialing | ☐ | **S8** active sub |
| 6 | Open billing / invoices | New invoice listed | ☐ | **S9** invoice |

---

## E3 — AI Conversation parcours (RECOMMENDED — showcases core value)

| # | Step | Expected result | Pass | Screenshot |
|---|------|-----------------|------|------------|
| 1 | Login → go to Datasets | Dataset list | ☐ | — |
| 2 | Upload a CSV/Excel dataset | Appears in list with row count | ☐ | **S10** dataset |
| 3 | Open chat scoped to that dataset | Chat screen | ☐ | — |
| 4 | Ask "Summarize this data" | AI reply grounded in data (<30s) | ☐ | **S11** AI reply |
| 5 | Ask a follow-up question | Context retained | ☐ | — |
| 6 | Export conversation as PDF | PDF downloads and opens | ☐ | **S12** PDF |
| 7 | Reopen conversation list | Conversation persisted | ☐ | **S13** history |

---

## Recording option (instead of screenshots)
A 30–60s screen recording of E1 (and E2/E3 if shown) is accepted in place of individual
screenshots. Save as `e2e-auth.mp4` etc. and reference it in the report annex.
