"use client";

import type { ReactNode } from "react";
import { BookingProvider } from "@/lib/bookings";
import { AppUiProvider } from "@/lib/i18n";
import { ProgressProvider } from "@/lib/progress";
import { StudentAuthProvider } from "@/lib/studentAuth";
import { BookingHost } from "./BookingModal";
import { ChatDrawerProvider } from "./ChatDrawer";
import { IntroConsentProgressSync } from "./IntroConsentCard";

export function Providers({ children }: { children: ReactNode }) {
  return (
    <AppUiProvider>
      <ProgressProvider>
        <BookingProvider>
          <StudentAuthProvider>
            <IntroConsentProgressSync />
            <ChatDrawerProvider>
              {children}
              <BookingHost />
            </ChatDrawerProvider>
          </StudentAuthProvider>
        </BookingProvider>
      </ProgressProvider>
    </AppUiProvider>
  );
}
