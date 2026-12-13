"use client";

import type { ReactNode } from "react";
import { BookingProvider } from "@/lib/bookings";
import { AppUiProvider } from "@/lib/i18n";
import { ProgressProvider } from "@/lib/progress";

export function Providers({ children }: { children: ReactNode }) {
  return (
    <AppUiProvider>
      <ProgressProvider>
        <BookingProvider>{children}</BookingProvider>
      </ProgressProvider>
    </AppUiProvider>
  );
}
