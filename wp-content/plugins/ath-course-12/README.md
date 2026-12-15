# ATH Course

WordPress plugin scaffold for the Art Tutor Hanoi **Basic Course 5–8** session strip (ported from `wp-content/themes/art-tutor-hanoi/sample/`).

Plugin folder: `ath-course-12/` (stable slug). Display name in WP Admin: **ATH Course**.

## Activate

1. Deploy `wp-content/plugins/ath-course-12/` to the live site (SSH/rsync into `…/wp-content/plugins/ath-course-12/`).
2. WP Admin → Plugins → Installed Plugins → find **ATH Course** → **Activate** (do this manually if it is inactive).
3. Edit a student profile post (Learner’s artworks category, e.g. Suki).
4. In the **ATH Course** meta box: check **Enable Basic Course 5–8 block**, set **Today session #** and **Standing**, Update.

There is no student CPT. Profiles are normal `post`s detected via theme `ath_is_learner_artwork_post()` (or the same category slugs).

## Show the block

**Auto (default):** when enabled, the plugin prepends the course block above `the_content` on that student singular page.

**Shortcode:**

```
[ath_course_12]
[ath_course_12 role="parent"]
[ath_course_12 role="teacher"]
[ath_course_12 role="admin"]
[ath_course_12 post_id="22129" force="1"]
```

**Action hook:**

```php
do_action( 'ath_course_12_render', $post_id, $role );
```

**Role:** any logged-in WordPress user sees the admin UI. Guests see parent. `?ath_c12_role=teacher|parent|admin` (or a shortcode `role` attribute) still switches the view.

**Filter to turn off auto-inject:** `ath_course_12_auto_inject` (return false).

## Active strip vs Sessions bank

- **Active** = the student’s ordered session instances. **Not capped at 12** — grow via bank edge/gap insert; drag a slot out to remove.
- **Sessions bank** = lesson templates. Admin can **Add session**, edit EN/VI + guide (localStorage), delete via hover × or drag out (blocked while in Active).
- Step editors show current images + Image URL/upload/delete and Video URL/optional upload. Cloudinary unsigned upload when `ATH_C12_CLD_CLOUD` + `ATH_C12_CLD_UPLOAD_PRESET` (or `ath_c12_cloudinary` filter) are set; otherwise local file preview fills the URL field.
- **Sessions** = fixed lesson templates (Course 1 + Course 2 bank). Drag a bank lesson onto an Active slot to replace it (duplicates allowed).

## Real vs mock

| Piece | Status |
| --- | --- |
| Plugin bootstrap, shortcode, auto-inject, role nav | **Real** |
| Meta: `_ath_c12_enabled`, `_ath_c12_today`, `_ath_c12_mode` | **Real** (this student post) |
| Meta `_ath_c12_active` JSON | **Real** — Active order and assigned sessions, keyed by student post |
| Meta `_ath_c12_reviews` | **Real** — After class stars and note for this student. Photo stays in the browser |
| Option `ath_c12_catalog` | **Real** — shared course names, session cards, and guides |
| Active strip reorder / insert / remove | **Real** — `POST .../posts/{id}/active` |
| Mark as Today in Admin UI | **Real** — `POST .../posts/{id}/today` |
| Teacher written plans for lessons 1–3 | Teacher role shows the same In class / Prepare accordion guide as Admin view (read-only). Standalone sample HTML plan pages remain under `/sample/` |
| Google Sheet | **Not used** at runtime (optional import later only) |
| Parent marks / reviews | Sample data in JS only |

## Structure

```
ath-course-12/
  ath-course-12.php
  README.md
  includes/   curriculum, student-meta, roles, assets, shortcode, hooks, admin-meta-box, rest
  assets/     css/course.css, js/course-roadmap.js
  templates/  course-block.php, after-class.php
```

## Where course data is stored

Shared catalog (one row in `wp_options`, key `ath_c12_catalog`): course names (`kids`, `pencil basic 1`), session card definitions, and guides. Editing a card on any student page updates that catalog for every student.

Per student (post meta on the learner artwork post; the post title is the student name):

| Meta key | What |
| --- | --- |
| `_ath_c12_active` | Active strip in order. Each item is `sid`, `lessonId` (assigned catalog card), `artworkId` (same id on neighbors = continue) |
| `_ath_c12_today` | Today mark, 1-based index into that strip |
| `_ath_c12_mode` | `new` or `continue` |
| `_ath_c12_reviews` | After class stars and note, keyed by lesson id |
| `_ath_c12_enabled` | Course block on/off |

A logged-in editor’s save writes those keys. The next page view, on any browser, reads them from `ATH_COURSE_12`. Writes still need `edit_post` on that student.

## Iterating

Keep lesson copy in `includes/curriculum.php` (PHP) and the richer guides/examples in `assets/js/course-roadmap.js` until a single curriculum source is chosen.


## Cloudinary unsigned upload

Public client config (not API secrets):

- `ATH_C12_CLD_CLOUD` = `duljd9uqm`
- `ATH_C12_CLD_UPLOAD_PRESET` = `ATH Course`
- `ATH_C12_CLD_FOLDER` = `ATH Course`

Uploads go under `{folder}/{card-title-slug}-{card-id}/{filename-stem}-{token}` via unsigned `folder` + `public_id` (session card name/id).

Override via wp-config constants, options `ath_c12_cld_cloud` / `ath_c12_cld_upload_preset` / `ath_c12_cld_folder`, or filter `ath_c12_cloudinary`. Do not put API keys or API secrets in the repo.
