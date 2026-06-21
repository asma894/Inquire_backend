# Full Regression Checklist — End of Project

> Run this once before the soutenance. Confirms all four sprints still pass together
> plus a smoke test on the deployed environment.

## 1. Automated backend (all sprints)

```
# From C:\laragon\www\AdminView\AdminView
php artisan test
```

- [ ] **171 passed** (or current total) — screenshot the summary line
- [ ] No failures, no skipped

```
vendor/bin/pint --test
```

- [ ] **PASS** — style clean (CI gate)

## 2. CI/CD

- [ ] Push to `main`, GitHub Actions → green (tests + Pint) — screenshot

## 3. Postman full collection replay

Run the whole collection with the Postman Runner against **local** (`http://127.0.0.1:8000`):

- [ ] Bloc A — Auth (login, me, logout, register, OTP flows)
- [ ] Bloc A+ — forgot/verify-reset/reset-password, verify-email, toggle-2fa
- [ ] Bloc B — plans, billing summary/invoices, home stats/datasets
- [ ] Bloc C — datasets list/import/preview/delete, providers
- [ ] Bloc D — stripe config/intent, subscriptions current/trial
- [ ] Screenshot the Runner summary (all green)

## 4. Deployed smoke test (Render — value-add)

> Render free tier cold-starts (~30–60s on first hit). Note this separately.

- [ ] `GET https://adminview-api.onrender.com/up` → 200
- [ ] `POST .../api/auth/login` → 200 + token
- [ ] Screenshot

## 5. Performance

```
powershell -ExecutionPolicy Bypass -File docs\testing\perf-test.ps1
powershell -ExecutionPolicy Bypass -File docs\testing\perf-test.ps1 -Base "https://adminview-api.onrender.com"
```

- [ ] Local table captured
- [ ] Render table captured (note cold-start on first run)
- [ ] Both pasted into report Performance section

## 6. E2E + cross-device

- [ ] E1 (auth) parcours done — screenshots S1–S4
- [ ] E2 (commerce) or E3 (AI) parcours done — screenshots
- [ ] Cross-device matrix filled (2 Android form factors)

## 7. Sign-off

- [ ] All sections above complete
- [ ] Report "Assurance qualité" chapter updated with final numbers and tables
