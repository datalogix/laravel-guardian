import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import AuthLayout from "./components/AuthLayout";
import Button from "./components/Button";
import IdentifierField from "./components/IdentifierField";
import type { IdentifierField as IdentifierFieldMetadata } from "./components/types";
import TextLink from "./components/TextLink";
import { useTranslator } from "./components/useTranslator";
import { useFocusOnError } from "./components/useFocusOnError";

interface Props {
  identifierField: IdentifierFieldMetadata;
  description: string;
  loginUrl: string | null;
  status: string | null;
  endpoints: { submit: string };
}

export default function ForgotPassword({
  identifierField,
  description,
  loginUrl,
  status,
  endpoints,
}: Props) {
  const t = useTranslator();
  const [formRef, focusOnError] = useFocusOnError();

  const { data, setData, post, processing, errors } = useForm({
    identifier: "",
  });

  function submit(event: FormEvent) {
    event.preventDefault();
    post(endpoints.submit, { onError: focusOnError });
  }

  return (
    <AuthLayout
      title={t("Forgot your password?")}
      description={description}
      status={status}
      footer={
        loginUrl && (
          <>
            {t("Remembered your password?")}{" "}
            <TextLink href={loginUrl}>{t("Log in")}</TextLink>
          </>
        )
      }
    >
      <form ref={formRef} className="space-y-4" onSubmit={submit}>
        <IdentifierField
          field={identifierField}
          value={data.identifier}
          onChange={(value) => setData("identifier", value)}
          error={errors.identifier}
          autoFocus
        />

        <Button type="submit" full processing={processing}>
          {t("Send reset link")}
        </Button>
      </form>
    </AuthLayout>
  );
}
