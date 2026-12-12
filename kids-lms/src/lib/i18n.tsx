"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from "react";
import type { Locale, LocalizedString, Role } from "./types";

type AppUiContextValue = {
  locale: Locale;
  setLocale: (locale: Locale) => void;
  role: Role;
  setRole: (role: Role) => void;
  t: (copy: LocalizedString) => string;
};

const AppUiContext = createContext<AppUiContextValue | null>(null);

const LOCALE_KEY = "kids-lms-locale";
const ROLE_KEY = "kids-lms-role";

export function AppUiProvider({ children }: { children: ReactNode }) {
  const [locale, setLocaleState] = useState<Locale>("vi");
  const [role, setRoleState] = useState<Role>("learner");
  const [ready, setReady] = useState(false);

  useEffect(() => {
    try {
      const savedLocale = localStorage.getItem(LOCALE_KEY) as Locale | null;
      const savedRole = localStorage.getItem(ROLE_KEY) as Role | null;
      if (savedLocale === "vi" || savedLocale === "en") setLocaleState(savedLocale);
      if (savedRole === "learner" || savedRole === "teacher") setRoleState(savedRole);
    } catch {
      /* ignore */
    }
    setReady(true);
  }, []);

  const setLocale = useCallback((next: Locale) => {
    setLocaleState(next);
    try {
      localStorage.setItem(LOCALE_KEY, next);
    } catch {
      /* ignore */
    }
  }, []);

  const setRole = useCallback((next: Role) => {
    setRoleState(next);
    try {
      localStorage.setItem(ROLE_KEY, next);
    } catch {
      /* ignore */
    }
  }, []);

  const translate = useCallback(
    (copy: LocalizedString) => copy[locale],
    [locale],
  );

  const value = useMemo(
    () => ({ locale, setLocale, role, setRole, t: translate }),
    [locale, setLocale, role, setRole, translate],
  );

  // Always render children so Next.js instant-navigation validation sees the
  // page segment. Locale/role hydrate from localStorage after mount (`ready`).
  void ready;

  return <AppUiContext.Provider value={value}>{children}</AppUiContext.Provider>;
}

export function useAppUi() {
  const ctx = useContext(AppUiContext);
  if (!ctx) throw new Error("useAppUi must be used within AppUiProvider");
  return ctx;
}
