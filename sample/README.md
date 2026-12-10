# Art Tutor Hanoi — sample scroll homepage

Standalone Scroll Craft prototype. **Not** the live WordPress theme. Do not deploy these files into `wp-content/themes/art-tutor-hanoi/`.

## Preview

From this folder:

```bash
# Option A: any static server
python3 -m http.server 4500 --bind 127.0.0.1

# Option B: Scroll Craft helper
node ../.agents/skills/scroll-craft/scripts/serve.mjs --root . --port 4500
# or, if the skill is installed:
node ~/.agents/skills/scroll-craft/scripts/serve.mjs --root . --port 4500
```

Then open [http://127.0.0.1:4500/](http://127.0.0.1:4500/).

You can also open `index.html` directly in a browser. Google Fonts need network; images are local under `assets/`.

## What’s inside

| File | Role |
|---|---|
| `index.html` | Page markup + section score |
| `site.css` | Brand tokens and composition |
| `site.js` | Slot-sheet lightbox (signature move) |
| `scrollcraft.css` / `scrollcraft.js` | Unmodified Scroll Craft engine |
| `assets/` | Local studio + student images |
| `scrollcraft/builds/ath-home/BRIEF.md` | Design brief |

## Hierarchy

1. Brand hero (full-bleed parallax)
2. Path cards: Workshops / Courses / Trial
3. Calendar teaser → click slot → lightbox → Adult/Kids/Workshop → mock book form
4. Student artwork + studio stats (one proof moment)
5. Free art feedback CTA
6. Short testimonials + light news + Book close

## Stats sources (on-page proof)

- **150+ artists / 40+ countries** — live marketing line on homepage community / students-artworks
- **Since 2021** — prior v2 homepage
- **2026 kids contest prizes** — live kids exhibition winners (US/AU contests)
- **3 free critiques / email / month** — free-art-feedback product rule (not a invented submission volume; monthly volume is unpublished)

## Intentional motion / image treatment

1. Hero: production homepage banner clip + light parallax  
2. Path cards: soft ken-burns (paused on hover)  
3. Student rail: pointer tilt + gentle scale as the pan progresses; feedback image reveal  
4. Stats: IntersectionObserver count-up (once; reduced-motion shows finals)  
5. Calendar slot lightbox booker
