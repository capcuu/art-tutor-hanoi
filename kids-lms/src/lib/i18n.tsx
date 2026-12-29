"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
  type ReactNode,
} from "react";
import type { StudioAgeBand } from "./gallery";
import type { Locale, LocalizedString, Role } from "./types";

type AppUiContextValue = {
  locale: Locale;
  setLocale: (locale: Locale) => void;
  role: Role;
  setRole: (role: Role) => void;
  ageBand: StudioAgeBand;
  setAgeBand: (band: StudioAgeBand) => void;
  t: (copy: LocalizedString) => string;
};

const AppUiContext = createContext<AppUiContextValue | null>(null);

const LOCALE_KEY = "kids-lms-locale";
const ROLE_KEY = "kids-lms-role";
const AGE_BAND_KEY = "kids-lms-age-band";

export function AppUiProvider({ children }: { children: ReactNode }) {
  const [locale, setLocaleState] = useState<Locale>("en");
  const [role, setRoleState] = useState<Role>("learner");
  const [ageBand, setAgeBandState] = useState<StudioAgeBand>("6-9");
  const [ready, setReady] = useState(false);
  const roleRef = useRef<Role>("learner");
  roleRef.current = role;

  useEffect(() => {
    try {
      const savedLocale = localStorage.getItem(LOCALE_KEY) as Locale | null;
      const savedRole = localStorage.getItem(ROLE_KEY) as Role | null;
      if (savedLocale === "vi" || savedLocale === "en") setLocaleState(savedLocale);
      // The old localStorage "teacher" role is no longer trusted: teacher tools
      // live on /teacher and require a server-verified admin session.
      void savedRole;
      setRoleState("learner");
      roleRef.current = "learner";
    } catch {
      /* ignore */
    }
    setReady(true);
  }, []);

  useEffect(() => {
    if (typeof document !== "undefined") {
      document.documentElement.lang = locale;
    }
  }, [locale]);

  const setLocale = useCallback((next: Locale) => {
    setLocaleState(next);
    try {
      localStorage.setItem(LOCALE_KEY, next);
    } catch {
      /* ignore */
    }
  }, []);

  const setRole = useCallback((next: Role) => {
    // Kept for API compatibility. Teacher mode can no longer be switched on
    // from the browser; only "learner" is honoured.
    void next;
    roleRef.current = "learner";
    setRoleState("learner");
    try {
      localStorage.removeItem(ROLE_KEY);
    } catch {
      /* ignore */
    }
  }, []);

  const setAgeBand = useCallback((next: StudioAgeBand) => {
    setAgeBandState(next);
    if (roleRef.current !== "teacher") return;
    try {
      localStorage.setItem(AGE_BAND_KEY, next);
    } catch {
      /* ignore */
    }
  }, []);

  const translate = useCallback(
    (copy: LocalizedString) => copy[locale],
    [locale],
  );

  const value = useMemo(
    () => ({
      locale,
      setLocale,
      role,
      setRole,
      ageBand,
      setAgeBand,
      t: translate,
    }),
    [locale, setLocale, role, setRole, ageBand, setAgeBand, translate],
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
