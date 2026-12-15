import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import Alert from "./components/Alert";
import AuthLayout from "./components/AuthLayout";
import Button from "./components/Button";
import Field from "./components/Field";
import IdentifierField from "./components/IdentifierField";
import type { IdentifierField as IdentifierFieldMetadata } from "./components/types";
import { useTranslator } from "./components/useTranslator";
import { useFocusOnError } from "./components/useFocusOnError";

interface Props {
  identifierField: IdentifierFieldMetadata;
  token: string;
  identifier: string;
  status: string | null;
  endpoints: { submit: string };
}

export default function ResetPassword({
  identifierField,
  token,
  identifier,
  status,
  endpoints,
}: Props) {
  const t = useTranslator();
  const [formRef, focusOnError] = useFocusOnError();

  const { data, setData, post, processing, errors, reset } = useForm({
    token,
    identifier,
    password: "",
    password_confirmation: "",
  });

  function submit(event: FormEvent) {
    event.preventDefault();
    post(endpoints.submit, {
      onError: focusOnError,
      onFinish: () => reset("password", "password_confirmation"),
    });
  }

  return (
    <AuthLayout
      title={t("Reset your password")}
      description={t("Choose a new password for your account")}
      status={status}
    >
      <form ref={formRef} className="space-y-4" onSubmit={submit}>
        {/* tabIndex={-1}: the token has no field, so focusOnError focuses this alert. */}
        {errors.token && (
          <Alert variant="danger" tabIndex={-1}>
            {errors.token}
          </Alert>
        )}

        <IdentifierField
          field={identifierField}
          value={data.identifier}
          onChange={(value) => setData("identifier", value)}
          error={errors.identifier}
          autoFocus={!identifier}
        />

        <Field
          name="password"
          label={t("New password")}
          type="password"
          autoComplete="new-password"
          value={data.password}
          onChange={(value) => setData("password", value)}
          error={errors.password}
          autoFocus={!!identifier}
        />

        <Field
          name="password_confirmation"
          label={t("Confirm new password")}
          type="password"
          autoComplete="new-password"
          value={data.password_confirmation}
          onChange={(value) => setData("password_confirmation", value)}
          error={errors.password_confirmation}
        />

        <Button type="submit" full processing={processing}>
          {t("Reset password")}
        </Button>
      </form>
    </AuthLayout>
  );
}
