import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import AuthLayout from "./components/AuthLayout";
import Button from "./components/Button";
import Field from "./components/Field";
import IdentifierField from "./components/IdentifierField";
import GuardianSlot from "./components/GuardianSlot";
import {
  RegisterFormContext,
  type RegisterFormData,
} from "./components/registerForm";
import type { IdentifierField as IdentifierFieldMetadata } from "./components/types";
import TextLink from "./components/TextLink";
import { useTranslator } from "./components/useTranslator";
import { useFocusOnError } from "./components/useFocusOnError";

interface Props {
  identifierField: IdentifierFieldMetadata;
  asksEmail: boolean;
  loginUrl: string | null;
  fields: RegisterFormData["fields"];
  status: string | null;
  endpoints: { submit: string };
}

export default function Register({
  identifierField,
  asksEmail,
  loginUrl,
  fields,
  status,
  endpoints,
}: Props) {
  const t = useTranslator();
  const [formRef, focusOnError] = useFocusOnError();

  const form = useForm<RegisterFormData>({
    name: "",
    identifier: "",
    email: "",
    password: "",
    password_confirmation: "",
    fields,
  });
  const { data, setData, post, processing, errors, reset, transform } = form;

  function submit(event: FormEvent) {
    event.preventDefault();
    transform(({ email, ...payload }) =>
      asksEmail ? { ...payload, email } : payload,
    );
    post(endpoints.submit, {
      onError: focusOnError,
      onFinish: () => reset("password", "password_confirmation"),
    });
  }

  return (
    <AuthLayout
      title={t("Create an account")}
      description={t("Enter your details to get started")}
      status={status}
      footer={
        loginUrl && (
          <>
            {t("Already have an account?")}{" "}
            <TextLink href={loginUrl}>{t("Log in")}</TextLink>
          </>
        )
      }
    >
      <form ref={formRef} className="space-y-4" onSubmit={submit}>
        <Field
          name="name"
          label={t("Name")}
          autoComplete="name"
          value={data.name}
          onChange={(value) => setData("name", value)}
          error={errors.name}
          autoFocus
        />

        <IdentifierField
          field={identifierField}
          value={data.identifier}
          onChange={(value) => setData("identifier", value)}
          error={errors.identifier}
        />

        {asksEmail && (
          <Field
            name="email"
            label={t("Email")}
            type="email"
            autoComplete="email"
            inputMode="email"
            placeholder="email@example.com"
            value={data.email}
            onChange={(value) => setData("email", value)}
            error={errors.email}
          />
        )}

        <Field
          name="password"
          label={t("Password")}
          type="password"
          autoComplete="new-password"
          value={data.password}
          onChange={(value) => setData("password", value)}
          error={errors.password}
        />

        <Field
          name="password_confirmation"
          label={t("Confirm password")}
          type="password"
          autoComplete="new-password"
          value={data.password_confirmation}
          onChange={(value) => setData("password_confirmation", value)}
          error={errors.password_confirmation}
        />

        <RegisterFormContext value={form}>
          <GuardianSlot place="register.fields" />
        </RegisterFormContext>

        <Button type="submit" full processing={processing}>
          {t("Create account")}
        </Button>
      </form>
    </AuthLayout>
  );
}
