# Mohammad Moin Uddin Moin — developer portfolio

A PHP 8.2+ portfolio with a private editor at `/owner/`. The public page reads the saved JSON on each request. The application uses PHP, CSS and browser JavaScript and runs on InfinityFree with Apache.

## Preview locally

Open PowerShell in the repository. With PHP and its `fileinfo` extension available, run:

```powershell
php -S 127.0.0.1:8000 -t . router.php
```

Open [the portfolio](http://127.0.0.1:8000/) or [the owner editor](http://127.0.0.1:8000/owner/). Press Ctrl+C to stop. `make` runs the same server. Use `make PORT=8001` to choose another port. Use the router when running the development server because PHP's server ignores Apache protection files.

`index.php` serves the dynamic page. Apache and the local router send requests for `/index.html` to PHP. The checked-in HTML file is a standalone preview for static hosts. Regenerate it from public defaults after a template or default-content change:

```powershell
python -c "import pathlib, subprocess; pathlib.Path('index.html').write_bytes(subprocess.check_output(['php', 'index.php', '--defaults']))"
```

## Sign in and edit

Use your existing owner password. For a **new installation** without an account, run `.\tools\create-owner.ps1` locally. The prompt hides the password. New or changed passwords must be 12–72 bytes. The setup tool refuses to overwrite an existing record. On a host without a terminal, create the record locally and transfer just `storage/owner.json` through the private hosting file manager or encrypted FTP during first setup.

- **Projects** lists thumbnails and publication status. Use **Add project** or **Edit**, set **Project position**, and save. Uncheck **Show on public site** to hide a project. Deleting a record requires confirmation.
- **Feature in selected projects** places a visible project first in the showcase. Other published projects appear under the additional-project heading. If you feature none, visitors see one collection in your saved order. Source and demo links are optional.
- **Case study and project status** holds optional fields for the objective, technical approach, architecture, features, contribution, challenges and status. Use the contribution field to describe your part in a team project.
- **Project gallery** accepts multiple screenshots with a caption per line. Reopen the project to edit captions, order or membership. Visitors can enlarge covers and screenshots, use arrow keys to move between images, and press Escape to return.
- **Profile and photos** controls the introduction, biography, contact copy, email, social links, portraits and current PDF résumé. Byte-identical portraits appear once on the public page. JPG, PNG, WebP and PDF uploads have a 5 MB application limit per file. PHP and the hosting account can impose lower request limits.
- **Page content** controls identity, availability, education, headings, navigation labels and button text. Clear availability whenever the message no longer applies.
- **Expertise** and **Extra sections** support adding, editing, reordering and removing entries. Give a custom section text, detail or a photo to include it in the public page and menu.
- **Security** changes the signed-in owner's password after checking the current one.

Saving updates the PHP page immediately. The browser remembers each visitor's chosen theme independently.

## Content and release boundaries

| Location | Purpose |
| --- | --- |
| `content/default.json`, `lib/layout.php` | Public starter content and field defaults |
| `storage/content.json` | Saved owner content, including paths to uploaded files |
| `storage/owner.json` | Private password hash |
| `assets/uploads/` | Owner photos, project media and PDFs |
| `storage/sessions/`, login-limit files and editor lock | Private runtime state |
| `dist/portfolio-deploy.zip` | Uploadable application release |
| `dist/review/` | Local screenshots, measurements and baseline evidence |

Saved content takes precedence. Missing layout fields receive defaults in memory. Adding optional case-study or selection fields requires no migration. Content writes use an editor lock, a revision check and a temporary file renamed into place. Media files have independent random names, so replacing a résumé or removing a gallery entry preserves the older file for recovery.

## Package and test

```powershell
python tools/package-deploy.py
python -m zipfile -l dist/portfolio-deploy.zip
```

The release uses an explicit allowlist for application files and bundled media. It includes the access rules for the root, library, defaults, private storage and uploads. The packager creates content-fingerprinted public CSS, JavaScript and editor CSS names and embeds those names in the release templates.

To repeat the end-to-end test locally, install the Python Playwright package and have Chrome available. These are development tools.

```powershell
python -m pip install --target dist/qa-deps playwright
python tools/test-release.py
```

The test packages the real app, runs PHP on loopback, opens Chrome at seven widths and exercises owner editing. It overlays the ZIP twice in a disposable web root and compares SHA-256 checksums of server-only data. Screenshots and layout measurements are written under `dist/review/`.

## Deploy after review

The **Deploy portfolio to InfinityFree** workflow runs on pushes to `main` and supports manual dispatch on that branch. The existing `FTP_USERNAME` and `FTP_PASSWORD` repository secrets and `FTP_DIRECTORY` variable remain valid. In a fresh repository, configure these under **Settings → Secrets and variables → Actions**. Copy FTP credentials from **FTP Details** in InfinityFree. Set the directory to the folder currently containing the live `index.php`, either `/htdocs` or `/moin-uddin.freedev.app/htdocs`.

After approving the committed review branch and making a private backup, the following commands fast-forward `main` and trigger the configured upload on the final push. Run each command only after the previous one succeeds. If either fast-forward fails, reconcile the branches and retest before release.

```powershell
git switch main
git pull --ff-only origin main
git merge --ff-only review/portfolio-redesign
git push origin main
```

GitHub Actions checks the package, lints PHP and JavaScript, then uploads over encrypted FTP. It transfers assets and supporting files first, then the owner and public entry pages. It overwrites release files in place and retains server-only files, including older fingerprinted assets. FTP updates individual files, so a release is not an atomic directory swap.

For a manual release, extract the ZIP **locally** and upload its contents, including hidden access rules, into the existing web root. Use the same upload order. Keep remote-directory deletion and remote cleanup disabled.

## Backup and recovery

1. Pause dashboard edits. From the private hosting file manager or encrypted FTP, download `storage/content.json`, `storage/owner.json` and the entire `assets/uploads/` tree to encrypted storage outside the website and repository. Keep filenames and folder structure intact. Record the current release commit and keep its application ZIP.
2. Check that the JSON is readable, the account backup contains a password hash, and the saved media paths exist in the backup. Restore a copy into a separate local web root to verify the portfolio and sign-in. Keep credentials and private backup files out of logs and Git.
3. To roll back **application code**, overlay the previous known-good release, uploading its entry pages last. Preserve the current private records and media. For a GitHub-driven rollback of this single redesign commit, review and test `git revert <redesign-commit>` and push the resulting commit to `main` after approval.
4. To recover **lost content**, first take a fresh backup of the current state and pause edits. Restore the matching uploaded files, then replace the saved content record from the same backup. Restore the owner record only when recovering the account. Keep all required `.htaccess` files in place. Fresh sessions, locks and login counters can be generated locally.

## Security and hosting

Production requires HTTPS, Apache access rules and PHP write access to `storage/` and `assets/uploads/`. The editor verifies password hashes, regenerates session IDs, expires idle sessions after one hour, checks CSRF tokens and rate-limits failed sign-ins. Form output is escaped. Public project and profile URLs use HTTPS. Uploaded images undergo server-side MIME and image checks before receiving a random filename. The editor sends a no-index header. Private-file access relies on Apache rules in production and the allowlisted local router during development.

The retired MySQL prototype under `admin/`, `config/` and its standalone PHP entry points is outside the release. Historical versions of `config/database.php` and `README.md` included a prototype administrator password. If you deployed that prototype or reused its password, change the affected password in each such installation. The current owner system stores its own hash outside Git.

See [the redesign review](PORTFOLIO-REVIEW.md) for measured results, release checks and remaining production verification.
