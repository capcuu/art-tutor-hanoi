# Kids LMS (Coursera-like prototype)

Standalone Next.js bilingual LMS for Art Tutor Hanoi Kids contest prep.

- Seed course: **Global Canvas 2027** (Ecosystem Engineers)
- 6 sessions with Pass gate (localStorage demo, no auth)
- Learner upload + teacher Pass/Fail + comment
- VI/EN toggle · Learner/Teacher role switch
- Wild At Art cues: Research → Create → Reflect → Submit

```bash
npm install
npm run dev
```

Open [http://localhost:3000](http://localhost:3000).

## Preview unlock

`NEXT_PUBLIC_UNLOCK_ALL` defaults to **on** for the static export at https://kids.arttutorhanoi.com so Intro and sessions 1–6 stay open for content and UI review. Pass/Fail grading still saves progress.

To restore the real gate (a session stays locked until the previous one is Pass):

```bash
NEXT_PUBLIC_UNLOCK_ALL=false npm run build
```

## Teacher booking

The top bar button (**Đặt lịch** / **Book**, before the language toggle) opens the booking modal and shows calls left, for example **Còn 3/3 lượt**. Hover shows the 24-hour note. Each course has 2 flexible calls for Sessions 1–5 and 1 reserved call for the Session 6 review (`src/data/bookingConfig.ts`). Cancelling before the start time returns that call. It is not in the sidebar. Slots, length, lead time, and the 14-day window live in `src/data/bookingConfig.ts`. Bookings stay in `localStorage` (`kids-lms-bookings-v1`) until **Reset demo**. `createBooking`, `cancelBooking`, and `confirmBooking` in `src/lib/booking.ts` are the seam for a later API or calendar. In Teacher view, paste a Meet/Zoom link and confirm so the learner sees **Đã xác nhận** and **Vào phòng học**.
