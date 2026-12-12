import { notFound } from "next/navigation";
import { CourseShell } from "@/components/CourseShell";
import { LessonView } from "@/components/LessonView";
import { getSession, sessions } from "@/lib/content";

type Props = {
  params: Promise<{ sessionId: string }>;
};

export function generateStaticParams() {
  return sessions.map((s) => ({ sessionId: s.id }));
}

export default async function SessionPage({ params }: Props) {
  const { sessionId } = await params;
  const session = getSession(sessionId);
  if (!session) notFound();

  return (
    <CourseShell>
      <LessonView session={session} />
    </CourseShell>
  );
}
