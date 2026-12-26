import type { ComponentProps, ReactNode } from "react";

type Props = Omit<ComponentProps<"a">, "href"> & {
  href: string;
  children: ReactNode;
};

/**
 * Native anchor for static export (`output: "export"`).
 * Next.js <Link> calls preventDefault for client soft-nav, but soft-nav
 * does not complete on this Bluehost static host — clicks look dead.
 */
export function StaticLink({ href, children, ...rest }: Props) {
  const normalized =
    href === "/" ||
    href.startsWith("http") ||
    href.startsWith("mailto:") ||
    href.startsWith("#") ||
    href.includes("?") ||
    href.includes("#")
      ? href
      : href.endsWith("/")
        ? href
        : `${href}/`;

  return (
    <a href={normalized} {...rest}>
      {children}
    </a>
  );
}
