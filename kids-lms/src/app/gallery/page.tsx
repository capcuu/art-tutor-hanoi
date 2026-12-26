import { CourseShell } from "@/components/CourseShell";
import { WinningGallery } from "@/components/WinningGallery";

export default function GalleryPage() {
  return (
    <CourseShell>
      <WinningGallery mode="full" />
    </CourseShell>
  );
}
