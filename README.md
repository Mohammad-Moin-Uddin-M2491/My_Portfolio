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

Sign in at `/owner/`. Add, edit, hide, or delete projects in **Projects**. Use **Profile and photos** for your introduction, About text, contact details, profile links, main and About photos, and résumé. Uploads accept JPG, PNG, or WebP images and PDF résumés, each up to 5 MB. Saving publishes immediately.

`style.css` controls the public design. `content/home.html` contains fixed layout and copy that is not currently in the editor. `content/default.json` is initial content. The old `index.html` is retained as a historical static copy; the live page is `index.php`.

## Deployment

Use PHP 8.2+ hosting with Apache and `.htaccess` support. Enable `mod_rewrite`, serve over HTTPS, and ensure PHP can write to `storage/` and `assets/uploads/`. Create the owner account on the server with the command above, or securely transfer an existing `storage/owner.json`. Do not commit that file.

Run `python tools/package-deploy.py` to create `dist/portfolio-deploy.zip`. Upload the archive's **contents** into the host's web root (often `htdocs/`), keeping the folder structure and hidden `.htaccess` files. The archive excludes credentials, saved edits, and uploaded media. Upload `storage/owner.json`, `storage/content.json`, and `assets/uploads/` separately if they exist locally. Verify that `https://YOUR-SITE/storage/owner.json` returns 403 or 404 before signing in to the live editor.

The old `admin/`, `config/`, `login.php`, `setup.php`, and `test_*.php` are an unrelated prototype and are excluded from the archive. Static hosting such as GitHub Pages cannot run this editor.
