# Portfolio redesign review

Local review branch: `review/portfolio-redesign`. Production baseline: `a4cdad1`. The redesign was tested with PHP 8.2.12, Playwright and desktop Chrome. Tests used randomly generated local credentials and temporary web roots. A separate read-only preview used the existing checkout's saved content.

## What the production comparison established

At 1440 Ã— 900 and 100% zoom, a fresh browser received InfinityFree's verification page, loaded its script, and then reached the portfolio at `/?i=1`. The final response contained the expected PHP-rendered sections. Its HTML differed from the default checkout because the website contained owner-managed content. The public release workflow for `a4cdad1` reported successful packaging and FTP steps. [Deployment run](https://github.com/Mohammad-Moin-Uddin-M2491/My_Portfolio/actions/runs/46650621180)

| Fresh production browser | Observed result |
| --- | --- |
| Final HTML | HTTP 200, `text/html; charset=utf-8`, 7,920 bytes, `max-age=0` |
| CSS | HTTP 200, `text/css`, 9,382 bytes, 98 parsed rules. SHA-256 begins `3d4bfea434f942dc`, matching the Git release blob |
| JavaScript | HTTP 200, `application/javascript`, 2,786 bytes. SHA-256 begins `88320e7177355e47` |
| CSS and JS cache lifetime | 2,592,000 seconds, or 30 days, under unversioned URLs |
| Browser errors | Zero recorded console errors or page exceptions |

Independent HTTP requests without a browser also received **HTTP 200 verification HTML** for the homepage and script. A status check alone therefore cannot diagnose CSS or JS delivery. The normal browser ultimately received the correct resource types without an HTTP redirect on either asset.

| Original selector | Live computed result |
| --- | --- |
| `.hero` | 1,200px grid with two columns of 668px and 445px, height 780px |
| `.projects` | Two 587px grid columns |
| `.project` | First card height 553px |
| `.portrait` | 445 Ã— 496px frame |
| `.hero-links` | Flex layout with a 22.4px horizontal gap |
| `.theme-toggle` | Styled flex button, 109 Ã— 37px |
| `.skip` | Absolutely positioned at âˆ’70px before focus |

The previous stylesheet and unchanged asset URLs establish an actual cache-invalidation defect. Some selectors, including the theme button and social-link group, were newly introduced while browsers could still reuse the preceding stylesheet. The older hero sizing, section spacing and four rendered empty-art blocks account for the excessive height and repetition visible in a fresh session. The template also rendered the About portrait unconditionally. The reported fully unstyled layout, joined links and exposed skip link did not reproduce in fresh Chrome. Establishing their precise historical cause would require the affected browser's original network or cache evidence.

The raw before-state response headers, computed styles and original screenshots are saved locally in [the baseline evidence directory](dist/review/baseline/).

## Public site and editor

- The hero leads with the owner's name, then role, introduction and actions. The framed portrait includes editable education and optional availability. Social links have distinct icons and accessible text.
- The project template preserves IDs, saved order, visibility, tags, categories, media, captions and optional links. Featured projects precede the additional collection. A first project with a cover can use a horizontal desktop layout, including for older content. Projects without images render compact text cards. The default portfolio project has the previously deployed cover, which the owner can replace with a project screenshot.
- Optional case-study fields support private work and team contributions. The native image dialog supports Escape, arrow keys, captions and focus return. Screenshot previews preserve image proportions.
- The navigation uses the saved section labels. Skills, About, custom sections and contact have distinct headings. Empty custom sections are suppressed. Byte-identical hero and About photos render once, including when uploaded under different names.
- Both themes use the same typography, spacing and accent system. The menu, keyboard focus, skip link, anchor offsets and reduced-motion setting were exercised in Chrome. The three sampled light-theme text/background pairs had contrast ratios of 15.25:1, 5.92:1 and 7.27:1. Dark pairs measured 15.55:1, 8.82:1 and 9.52:1.
- The editor has a desktop sidebar, wrapping mobile navigation, publication states, thumbnails, a case-study disclosure, featured selection, and announced save messages. Profile, rÃ©sumÃ©, page copy, expertise, custom sections, media ordering, deletion confirmations and password changes retain their existing form actions.

## Compatibility and storage

`site_data()` reads saved owner JSON first. New fields are optional. Older collections render without rewriting records. The standalone HTML preview can be generated using a CLI-only default-content switch, keeping private saved content out of the static snapshot.

JSON content, owner authentication, login counters, sessions, locks, uploaded images and uploaded rÃ©sumÃ©s stay outside the deployment artifact. The release contains the access rules under those directories. Editor writes preserve the lock, revision check and atomic rename. Older uploaded files remain available after replacement or removal from a gallery.

The existing owner password continues to verify. New or changed passwords require 12â€“72 bytes. Credential changes use an atomic record replacement. Concurrent login attempts serialize their counter updates.

## Security and repository history

The review covered session cookies and regeneration, password hashing and rotation, protected POST handlers, CSRF and stale revisions, output escaping, HTTPS links, media paths, MIME/image validation, random filenames, protected directories and deployment exclusions. Local routing now explicitly allows public routes and asset types. The owner response carries a no-index header, and production access rules also cover the retired standalone entry points.

A path and credential-pattern review covered tracked files and reachable history across 53 commits in the pre-redesign checkout. It identified a historical prototype administrator password in `config/database.php` and `README.md`. Commit `df6165b` is one affected historical location. The literal is absent from both files at the review baseline. If an old prototype still accepts it, change that password and any reused credentials. The historical value was not printed, and the review performed no credential rotation or history rewrite. No tracked production owner record, saved JSON, user uploads or matching live API/FTP token was identified. Pattern scanning cannot establish whether credentials were exposed elsewhere.

The original bundled rÃ©sumÃ© in commit `faadb85` had a valid PDF header. A later change added a byte before that header and altered the binary comment. The fix restores the original tracked document. The remaining document-object bytes matched exactly, and the restored cross-reference offset points to the correct table. Uploaded rÃ©sumÃ©s keep their own paths and bytes.

## Test record

| Check | Observed result |
| --- | --- |
| Responsive public and editor views | Passed at 360, 390, 768, 1024, 1280, 1440 and 1920px. No horizontal document overflow in the tested views |
| Desktop hero | At 1440px the new default hero measured 582px tall with a 385px portrait. The 360px and 390px layouts stack |
| Public interactions | Passed theme persistence, mobile menu and Escape, active section, skip-link focus, rÃ©sumÃ© response, social targets, image loading, project viewer, keyboard gallery and custom sections |
| Owner lifecycle | Passed sign-in with an existing shorter password, private-source project creation, cover plus two gallery uploads, caption editing, ordering, hide/publish, profile and rÃ©sumÃ© replacement, expertise and custom edits, record deletion, password change, logout and sign-in with the new password |
| Negative checks | A plain-text file labelled PNG was rejected. A stale edit was rejected. Signed-out writes and a missing CSRF token were rejected. Private JSON routes returned denial locally |
| Packaged PHP and JavaScript | Eight PHP files linted, both release JS copies passed syntax checks, archived PHP rendered, ZIP integrity passed |
| Persistence | Two in-place, non-deleting overlays passed. SHA-256 comparisons covered 5 pre-existing files on pass one and 15 private/runtime/upload files on pass two. The second overlay retained an active local editing session and allowed further edits |
| Package | 39 entries, including the new project template, the real preview image, fingerprinted resources, robots, sitemap and five required access-rule files |
| Runtime errors | No unexpected browser errors, failed asset responses or PHP warnings during the successful suite |

### Visual evidence

The clean-default screenshots show the starter content. The separate saved-content previews show what this checkout actually renders with its existing owner data. The desktop lead project was adjusted after inspecting the older saved-content layout to reduce the empty area alongside a short text card.

- [Desktop light](dist/review/desktop-light.png) Â· [Desktop dark](dist/review/desktop-dark.png) Â· [Desktop projects](dist/review/desktop-projects.png)
- [Mobile home](dist/review/mobile-home.png) Â· [Mobile projects](dist/review/mobile-projects.png)
- [Editor dashboard](dist/review/owner-dashboard.png) Â· [Mobile editor](dist/review/owner-mobile.png) Â· [Project editing](dist/review/owner-project-edit.png)
- [Existing local content](dist/review/current-local-home.png) Â· [Existing local projects](dist/review/current-local-projects.png) Â· [Measurements](dist/review/public-layout.json)

## Changed files

| Area | Files |
| --- | --- |
| Public presentation | `index.php`, `index.html`, `style.css`, `script.js`, new `lib/projects.php`, `assets/favicon.svg`, restored `assets/Mohammad_Moin_Uddin_Moin_Professional_CV.pdf` |
| Data and authentication | `lib/site.php`, `lib/layout.php`, `lib/auth.php`, `content/default.json` |
| Owner editor | `owner/index.php`, `owner/owner.css`, `owner/project-media.php`, `tools/create-owner.php`, `tools/create-owner.ps1` |
| Delivery and indexing | `.github/workflows/deploy.yml`, `tools/package-deploy.py`, `router.php`, `.htaccess`, new `robots.txt` and `sitemap.xml` |
| Review and maintenance | New `tools/test-release.py`, new `.gitattributes` for binary assets, `.gitignore`, `README.md`, this report |

## Release and remaining verification

The existing main-branch trigger, FTP secret names, deployment directory setting and encrypted upload remain in place. Packaged entry pages refer to content-fingerprinted assets. FTP transfers supporting files first and entry pages last; older cached pages can continue referencing an earlier asset. The two local overlays model those overwrite and retention rules. They cannot verify remote FTP permissions, partial transfer handling, InfinityFree verification behavior after release, or Apache overrides on the actual host.

After approval, back up current owner records and uploads, release the reviewed commit, check the Actions run, and open the deployed public page and owner sign-in in a fresh browser. Confirm that release CSS/JS load with their expected MIME types and that the saved projects and rÃ©sumÃ© still appear. Private file denials should be verified in the authenticated hosting environment. Safari, Firefox, physical devices and assistive-technology sessions were outside the performed browser tests.

Preview, package, deployment, backup, restore and rollback commands are in [the operating instructions](README.md).
