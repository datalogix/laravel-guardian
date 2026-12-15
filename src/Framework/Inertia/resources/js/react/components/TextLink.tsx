import { Link, type InertiaLinkProps } from "@inertiajs/react";

export default function TextLink({ className, ...props }: InertiaLinkProps) {
  return (
    <Link
      {...props}
      className={[
        "font-medium text-zinc-900 underline underline-offset-4 hover:no-underline dark:text-zinc-100",
        className,
      ]
        .filter(Boolean)
        .join(" ")}
    />
  );
}
