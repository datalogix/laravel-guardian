import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import AuthLayout from "./components/AuthLayout";
import Button from "./components/Button";
import TextLink from "./components/TextLink";
import { useTranslator } from "./components/useTranslator";

interface Props {
  logoutUrl: string | null;
  status: string | null;
  endpoints: { submit: string };
}

export default function EmailVerificationPrompt({
  logoutUrl,
  status,
  endpoints,
}: Props) {
  const t = useTranslator();

  const { post, processing } = useForm({});

  function resend(event: FormEvent) {
    event.preventDefault();
    post(endpoints.submit);
  }

  return (
    <AuthLayout
      title={t("Verify your email")}
      description={t(
        "Click the link we emailed you to verify your address. Didn't get it? We can send you another.",
      )}
      status={status}
      footer={
        logoutUrl && (
          <TextLink href={logoutUrl} method="post">
            {t("Log out")}
          </TextLink>
        )
      }
    >
      <form className="space-y-4" onSubmit={resend}>
        <Button type="submit" full processing={processing}>
          {t("Resend verification email")}
        </Button>
      </form>
    </AuthLayout>
  );
}
