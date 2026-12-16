export type Locale = "vi" | "en";
export type Role = "learner" | "teacher";
export type GradeStatus = "none" | "pending" | "pass" | "fail";
export type WildPhase = "research" | "create" | "reflect" | "submit";

export type LocalizedString = { vi: string; en: string };

/** Global Canvas contest age group on sample artworks. */
export type ContestAgeGroup = "4–7" | "8–11" | "12–16";

/** Contest band, or "all" when a sample is shown for every age in LessonView. */
export type ArtworkAgeGroup = ContestAgeGroup | "all";

export type ArtworkExample = {
  url: string;
  alt: LocalizedString;
  credit: string;
  note: LocalizedString;
  /** Contest age band. "all" passes every LessonView age filter. */
  ageGroup: ArtworkAgeGroup;
};

export type SessionContent = {
  id: string;
  number: number;
  slug: string;
  /** Orientation lesson before studio Session 1 */
  isIntro?: boolean;
  /** Cloudinary intro clip, one file per locale. */
  videoUrl?: LocalizedString;
  /** Optional exercise demo clip (e.g. Session 2 beaver sketch). */
  demoVideo?: {
    url: LocalizedString;
    poster: LocalizedString;
    label: LocalizedString;
  };
  title: LocalizedString;
  subtitle: LocalizedString;
  wildPhases: WildPhase[];
  theory: LocalizedString[];
  examples: {
    "6-9": LocalizedString;
    "10-14": LocalizedString;
    "15-18": LocalizedString;
  };
  exercise: LocalizedString;
  difficulty: {
    "6-9": LocalizedString;
    "10-14": LocalizedString;
    "15-18": LocalizedString;
  };
  artworks: ArtworkExample[];
  note?: LocalizedString;
};

/** Sketch notes saved with the Session 1 submission. Session 2 only reads this. */
export type StoredSessionGuidance = {
  source: "gemini" | "template";
  paragraphs: LocalizedString[];
};

export type Submission = {
  sessionId: string;
  /** Artwork image (sessions that still upload a drawing). Optional for Session 1 text submit. */
  imageDataUrl?: string;
  fileName?: string;
  /** Session 1: free-text description (quiz q4 + q5). */
  description?: string;
  /** Session 1: snapshot of quiz answers + description fields. */
  quizAnswers?: Record<string, string | number>;
  /** Session 1: Gemini notes, or the template if that call failed. Not refetched later. */
  guidance?: StoredSessionGuidance;
  uploadedAt: string;
  status: GradeStatus;
  comment: string;
  gradedAt?: string;
};

export type ProgressState = {
  unlockedThrough: number;
  submissions: Record<string, Submission>;
};
