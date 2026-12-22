# BookLoop interface review

This first review covers layout and usability. Proposed changes await approval.

## Recommended order

1. **Make focus visible on dark navigation.** The global focus outline in resources/css/app.css uses #ad4c23. Against the #244c38 sidebar in app/Views/layouts/admin.php its calculated contrast is 1.77 to 1. Use a light outline on dark surfaces, retaining the existing offset. Tab through every admin link, including the current page and Marketplace link, and verify the ring stays visible.
2. **Align mobile navigation with keyboard order.** In app/Views/layouts/site.php the marketplace links precede the account controls in the HTML. Below the large breakpoint, order-last moves the marketplace links below them visually. At 390px the account button starts at y=20 and the marketplace row at y=84. After the logo, Tab follows the lower row first and jumps back up. Choose a consistent visual and DOM order without positive tabindex. Retest both directions as guest and member. At 320px the signed-in header already takes three rows, so preserve wrapping.
3. **Reduce repeated homepage actions.** The header and hero both offer Browse books and Sell a book. The hero heading alone occupies about 210px at 320px versus 157px at 390px. Try a smaller narrow-screen heading and one secondary link beside the search area. Compare search visibility and access to selling before adopting the change.
4. **Clarify the card link for screen readers.** In components/books.php the cover alt text repeats the title immediately before its heading inside the same link. Try empty alt text for redundant covers inside cards. Keep meaningful descriptions for standalone gallery images. Check that the listing title is announced once and the favorite control remains separate.

Keep the labeled search input, skip link, password toggle, inline error associations and empty search recovery. The browse template distinguishes invalid filters from zero matches and offers a route back to all books.

## Scope and retest

With Docker offline, local PHP rendered templates with synthetic data and stubbed session and CSRF helpers. Headless Edge loaded the compiled assets in frames at 320, 390, 768 and 1280 CSS pixels. Home with sample cards, registration, sign-in, book detail without photos, member dashboard and admin overview all fit the frame width in these 24 checks. This measures document overflow only. The keyboard finding follows from source order and rendered positions.

For a live retest, follow the [local setup](release.md#first-installation). On an existing installation run these commands from PowerShell.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
docker compose up -d --wait
curl.exe -fsS http://localhost:8080/health
```

Open localhost:8080 in Edge. Use responsive mode at each width. In the console compare document.documentElement.scrollWidth with document.documentElement.clientWidth. Check real photos, long titles, populated dashboards, filter validation, slow submissions and error pages. Repeat with keyboard and screen reader. Live sessions, assistive technology, touch devices and latency remain unverified.

## Live guest retest

With Docker running, Edge checked home, browse, a real listing, categories, sign-in, registration, empty search, invalid price range and a missing page at the same four widths. None of the 36 document widths exceeded the requested viewport. Four images loaded on the detail page. Empty search showed recovery guidance, an inverted price range returned 422 with an alert and the missing page returned 404. Both dashboards redirected guests with 303.

At 390px, simulated Tab presses on the live homepage reached the skip link, logo, Browse books, Categories, Sell a book, Sign in and Join free. Focus jumped from the marketplace row at y=97 back up to Sign in at y=32. This confirms the first navigation issue. Signed-in dashboards still need live testing.

## Phase 18.1 navigation update

The shared site layout now renders marketplace and account navigation in reading order. Exact path matches ignore query strings. The native My account disclosure includes a CSRF-protected sign-out form. Access refreshes the admin link flag when it checks the active account, including on the category directory. Server authorization still checks the database role independently.

At widths below 64rem, site.js collapses the links behind Menu. Without JavaScript the links remain visible. The desktop header uses the same links. The admin sidebar has a white focus outline. The homepage and listing cards are unchanged.

After changes, rebuild with the [Tailwind commands](development-guide.md#phase-7-shared-interface) and run `.\tests\run.cmd`. The isolated workflows check shortcut visibility for members and administrators. Edge checked the guest header at 320, 390, 768, 1024 and 1280px. At 390px, Tab moved down the open menu in order and Escape restored focus to Menu.

### Returning browser check

At 1878px, pairing the signed-in header with the previous stylesheet reproduced the stacked account icon and crowded links. The shared layout now includes a content hash in each CSS and JavaScript URL. After rebuilding, reload normally and verify the changed asset URL returns 200. The signed-in preview should show the logo, links and account control on one row.

**Exercise** At 390px, open Menu, then My account while signed in. Press Escape twice. Focus should return first to My account and then to Menu. Widen the window and check that the links appear without the hamburger button.
