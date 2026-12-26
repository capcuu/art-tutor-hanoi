import type { Metadata } from "next";
import { Be_Vietnam_Pro, Literata } from "next/font/google";
import { Providers } from "@/components/Providers";
import "./globals.css";

const display = Literata({
  variable: "--font-display",
  subsets: ["latin", "latin-ext", "vietnamese"],
  weight: ["500", "600", "700"],
});

const body = Be_Vietnam_Pro({
  variable: "--font-body",
  subsets: ["latin", "latin-ext", "vietnamese"],
  weight: ["400", "500", "600", "700"],
});

export const metadata: Metadata = {
  title: "Online Prep Course · Art Tutor Hanoi",
  description:
    "Art Tutor Hanoi Online Prep Course — Bilingual guided art course for Global Canvas 2027 (ages 6–16).",
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="en" className={`${display.variable} ${body.variable} h-full antialiased`}>
      <body className="min-h-full">
        <Providers>{children}</Providers>
      </body>
    </html>
  );
}
