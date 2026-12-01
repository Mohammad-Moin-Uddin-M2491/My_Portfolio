# Mohammad Moin Uddin Moin — Portfolio

A PHP portfolio with a private owner editor. Projects, profile text, photos, links, and résumé can be updated at `/owner/`. No database is needed.

## Local preview

Requires PHP 8.2+ with `fileinfo` enabled. From the project root:

```bash
make
```

Open http://127.0.0.1:8000/ in your browser. The private editor is at http://127.0.0.1:8000/owner/. Press Ctrl+C to stop the server.

If port 8000 is already used, run `make PORT=8001` and open http://127.0.0.1:8001/.

## Create the owner account

Choose a unique password of at least 5 characters. In PowerShell:

```powershell
.\tools\create-owner.ps1
```

The script hides your password while you type. Only a password hash is saved in `storage/owner.json`, which is excluded from Git. You can change it later in the editor's **Security** section. Keep a private backup of `storage/` and `assets/uploads/`; they contain your edits and uploaded media.

## Update content

Sign in at `/owner/`. Saving publishes to the PHP site immediately.

- **Projects** controls project order, visibility, descriptions, technologies, and links. Upload a cover and a gallery of screenshots. Give each screenshot a caption explaining what it shows. Open the project again to revise captions, change the order, or remove an image.
- **Profile and photos** controls your introduction, About text, contact details, profile links, portraits, and résumé. Images can be JPG, PNG, or WebP. Résumés must be PDFs. The application limit is 5 MB per file, subject to the host's PHP upload and request limits.
- **Page content** controls your name, role, location, availability, education, headlines, menu labels, and hero buttons.
- **Expertise** lets you add, edit, reorder, and remove individual entries. **Extra sections** adds standalone sections with text and an optional photo for experience, awards, or other work.

`index.php` renders the live page. Existing installations load their saved content from `storage/content.json`. New installations use `content/default.json`. The standalone `index.html` previews the default content on static hosts.

## Deployment

### Automatic updates from GitHub

The **Deploy portfolio to InfinityFree** workflow uploads the release on each push to `main`. Set up the connection once:

1. Open the InfinityFree hosting account for `moin-uddin.freedev.app` and find **FTP Details**.
2. In the GitHub repository, open **Settings → Secrets and variables → Actions → Secrets**. Create repository secrets named `FTP_USERNAME` and `FTP_PASSWORD` with the values from **FTP Details**.
3. On the **Variables** tab, create a repository variable named `FTP_DIRECTORY`. Use the directory containing this domain's current `index.php`, usually `/htdocs` or `/moin-uddin.freedev.app/htdocs`.
4. Open **Actions → Deploy portfolio to InfinityFree → Run workflow** and select `main`. Subsequent pushes trigger deployment automatically. The run log shows upload status.

Deployment uses the same files as the release ZIP. Owner edits publish immediately from the hosting account and take precedence over repository defaults. The workflow uploads application files and leaves server-only files in place.

### Manual upload

For an existing PHP installation, extract the updated package over the web root. Preserve the server's `storage/` and `assets/uploads/` directories during the update. Your owner account, previously uploaded images, and saved content live there.

Use PHP 8.2+ hosting with Apache and `.htaccess` support. Enable `mod_rewrite`, serve over HTTPS, and ensure PHP can write to `storage/` and `assets/uploads/`. Create the owner account on the server with the command above, or securely transfer an existing `storage/owner.json`. Do not commit that file.

Run `python tools/package-deploy.py` to create `dist/portfolio-deploy.zip`. Upload the archive's **contents** into the host's web root (often `htdocs/`), keeping the folder structure and hidden `.htaccess` files. The archive excludes credentials, saved edits, and uploaded media. Upload `storage/owner.json`, `storage/content.json`, and `assets/uploads/` separately if they exist locally. Verify that `https://YOUR-SITE/storage/owner.json` returns 403 or 404 before signing in to the live editor.

The old `admin/`, `config/`, `login.php`, `setup.php`, and `test_*.php` are an unrelated prototype and are excluded from the archive. Static hosting such as GitHub Pages cannot run this editor.
