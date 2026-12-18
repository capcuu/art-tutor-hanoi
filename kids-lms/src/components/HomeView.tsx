"use client";

import { useAppUi } from "@/lib/i18n";
import { CourseHome } from "./CourseHome";
import { TeacherQueue } from "./TeacherQueue";

/** Role-aware home: teacher sees grading queue, learner sees course home. */
export function HomeView() {
  const { role } = useAppUi();
  return role === "teacher" ? <TeacherQueue /> : <CourseHome />;
}
