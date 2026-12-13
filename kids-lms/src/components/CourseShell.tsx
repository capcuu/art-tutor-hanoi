"use client";

import type { ReactNode } from "react";
import { Sidebar } from "./Sidebar";
import { TopBar } from "./TopBar";

export function CourseShell({ children }: { children: ReactNode }) {
  return (
    <div className="flex min-h-screen flex-col">
      <TopBar />
      {/* Sidebar above main so lesson media never steals sidebar clicks if layers overlap. */}
      <div className="relative mx-auto flex w-full max-w-[1400px] flex-1 flex-col lg:flex-row">
        <Sidebar />
        <main className="relative z-0 min-w-0 flex-1 px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
          {children}
        </main>
      </div>
    </div>
  );
}
