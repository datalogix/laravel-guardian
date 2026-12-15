import type { ComponentProps } from "react";
import AuthLayout from "./AuthLayout";

// The pages of a logged-in user's account. Replace it with the layout of your application, with its menu.
export default function AuthenticatedLayout(
  props: ComponentProps<typeof AuthLayout>,
) {
  return <AuthLayout {...props} />;
}
