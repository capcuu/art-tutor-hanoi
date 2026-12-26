import type { Metadata } from "next";
import { TeacherPortal } from "@/components/TeacherPortal";

export const metadata: Metadata = {
  title: "Online Prep Course · Teacher",
  robots: { index: false, follow: false },
};

export default function TeacherPage() {
  return <TeacherPortal />;
}
