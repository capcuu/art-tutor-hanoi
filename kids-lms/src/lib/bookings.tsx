"use client";

import {
  createContext,
  useCallback,
  useContext,
  useMemo,
  useSyncExternalStore,
  type ReactNode,
} from "react";
import { sessions } from "./content";
import {
  BOOKING_STORAGE_KEY,
  cancelBooking,
  clearBookingsStorage,
  confirmBooking,
  createBooking,
  loadBookings,
  parseStoredBookings,
  saveBookings,
  type Booking,
  type BookingInput,
  type ConfirmBookingResult,
  type CreateBookingResult,
} from "./booking";

const BOOKING_EVENT = "kids-lms-bookings-changed";

type BookingContextValue = {
  bookings: Booking[];
  createBooking: (input: BookingInput) => CreateBookingResult;
  cancelBooking: (id: string) => void;
  confirmBooking: (id: string, meetLink: string) => ConfirmBookingResult;
  resetBookings: () => void;
};

const BookingContext = createContext<BookingContextValue | null>(null);

const allowedLessonIds = sessions.map((session) => session.id);

function emitBookingChange() {
  window.dispatchEvent(new Event(BOOKING_EVENT));
}

function subscribe(onStoreChange: () => void) {
  window.addEventListener(BOOKING_EVENT, onStoreChange);
  window.addEventListener("storage", onStoreChange);
  return () => {
    window.removeEventListener(BOOKING_EVENT, onStoreChange);
    window.removeEventListener("storage", onStoreChange);
  };
}

function readSnapshot() {
  try {
    return localStorage.getItem(BOOKING_STORAGE_KEY) ?? "";
  } catch {
    return "";
  }
}

export function BookingProvider({ children }: { children: ReactNode }) {
  const raw = useSyncExternalStore(subscribe, readSnapshot, () => "");
  const bookings = useMemo(() => parseStoredBookings(raw), [raw]);

  const create = useCallback((input: BookingInput): CreateBookingResult => {
    const result = createBooking(loadBookings(), input, {
      now: new Date(),
      allowedLessonIds,
    });
    if (result.ok) {
      saveBookings(result.bookings);
      emitBookingChange();
    }
    return result;
  }, []);

  const cancel = useCallback((id: string) => {
    const next = cancelBooking(loadBookings(), id);
    saveBookings(next);
    emitBookingChange();
  }, []);

  const confirm = useCallback((id: string, meetLink: string): ConfirmBookingResult => {
    const result = confirmBooking(loadBookings(), id, meetLink);
    if (result.ok) {
      saveBookings(result.bookings);
      emitBookingChange();
    }
    return result;
  }, []);

  const resetBookings = useCallback(() => {
    clearBookingsStorage();
    emitBookingChange();
  }, []);

  const value = useMemo(
    () => ({
      bookings,
      createBooking: create,
      cancelBooking: cancel,
      confirmBooking: confirm,
      resetBookings,
    }),
    [bookings, create, cancel, confirm, resetBookings],
  );

  return (
    <BookingContext.Provider value={value}>{children}</BookingContext.Provider>
  );
}

export function useBookings() {
  const ctx = useContext(BookingContext);
  if (!ctx) throw new Error("useBookings must be used within BookingProvider");
  return ctx;
}
