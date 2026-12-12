"use client";

import type { ReactNode } from "react";
import { AppUiProvider } from "@/lib/i18n";
import { ProgressProvider } from "@/lib/progress";

export function Providers({ children }: { children: ReactNode }) {
  return (
    <AppUiProvider>
      <ProgressProvider>{children}</ProgressProvider>
    </AppUiProvider>
  );
}
