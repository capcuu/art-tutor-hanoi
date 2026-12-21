"use client";

import { CourseHome } from "./CourseHome";

/** Home is always the student course home. Teacher tools live on /teacher. */
export function HomeView() {
  return <CourseHome />;
}
