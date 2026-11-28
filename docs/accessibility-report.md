# Accessibility report — S3-32

Target (NFR-1): Lighthouse Accessibility ≥ 90 on six pages in both themes; axe DevTools 0 serious or critical issues.

## How to measure

1. Run the app (`php artisan serve` or `./vendor/bin/sail up -d`) and log in as `demo-user-01@example.test`
   (`demo-admin@example.test` for the admin page).
2. Chrome → F12 → **Lighthouse** → Mode: Navigation, Device: Desktop, Category: **Accessibility** only → Analyze.
3. Switch the theme in the account menu (Light / Dark) and repeat.
4. axe DevTools extension → **Scan all of my page** → count Serious and Critical.

## Checks done

- Manual check in the browser in both themes: System / Light / Dark switch in the account menu, on the login
  pages and on the landing page; the choice stays after a reload; no flash of the wrong theme.
- "Skip to content" appears on the first Tab and moves focus to `<main id="content">`.
- Automated: `ThemeTest` (7) and `ThemeColoursTest` (2) pass; contrast pairs were checked for both palettes
  while building the palette (FR-3).

## Lighthouse and axe results (not measured yet)

The table is left empty on purpose: Lighthouse and axe have not been run for this PR yet. Fill it in using the
steps above.

| Page | Lighthouse dark | Lighthouse light | axe serious/critical |
|---|---|---|---|
| `/login` | | | |
| `/movies` | | | |
| `/movies/{id}` (e.g. `/movies/27205`) | | | |
| `/watchlist` | | | |
| `/feed` | | | |
| `/admin/dashboard` | | | |

## Changes made in S3-32

- **Theme:** every colour is a token; light palette for "Light" and for "System" on a light OS; the theme is
  applied before the first paint (no flash). Charts and SVGs read the tokens.
- **Contrast (FR-3):** checked for both palettes, all ≥ 4.5:1 for text and ≥ 3:1 for form borders. Changed in the
  dark theme: `--text-faint` (4.0 → 5.3:1), text on solid red (3.5 → 4.5+:1), input borders (2.9 → 3.2:1).
- **Keyboard (FR-4):** "Skip to content" link first on every page; `<main id="content">`; visible
  `:focus-visible` outline (2 px accent) on every control, including the theme radios.
- **Names and errors (FR-5):** form errors are linked to their field (`aria-describedby`, `aria-invalid`);
  success and error messages use `role="status"` / `role="alert"`.
- **Motion (FR-6):** with "reduce motion" on, card hover movement and transitions are turned off; trailers never
  autoplay.

## Keyboard walk-through (AC-4)

Log in → search a movie → open it → add to watchlist → post a review → log out, using only Tab, Shift+Tab,
Enter and Space. Note any step where focus is lost or invisible:

-
