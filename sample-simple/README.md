# Art Tutor Hanoi — sample-simple homepage

Standalone native-scroll prototype. **Not** the live WordPress theme. Do not deploy these files into `wp-content/themes/art-tutor-hanoi/`.

Sibling of `/sample` (Scroll Craft). This build is simpler: normal document scroll, no pin/pan theater.

## Preview

```bash
cd sample-simple
python3 -m http.server 4501 --bind 127.0.0.1
```

Open [http://127.0.0.1:4501/](http://127.0.0.1:4501/).

## Hierarchy

1. Brand hero (full-bleed production banner clip)
2. Path cards: Workshops / Courses / Trial
3. Calendar teaser → slot → lightbox → Adult/Kids/Workshop → mock book form
4. Student artwork + studio stats (count-up)
5. Free art feedback CTA
6. Short testimonials + Book

News omitted on purpose (advisory: last / none).

## Motions

1. Soft hero video drift
2. Path-card ken-burns
3. Section fade-in + stats count-up

## Live URL

https://arttutorhanoi.com/sample-simple/
