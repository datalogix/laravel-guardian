import { Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import AuthLayout from "./components/AuthLayout";
import Button from "./components/Button";
import Checkbox from "./components/Checkbox";
import Field from "./components/Field";
import IdentifierField from "./components/IdentifierField";
import type { IdentifierField as IdentifierFieldMetadata } from "./components/types";
import TextLink from "./components/TextLink";
import { useTranslator } from "./components/useTranslator";
import { useFocusOnError } from "./components/useFocusOnError";

interface Props {
  identifierField: IdentifierFieldMetadata;
  forgotPasswordUrl: string | null;
  registerUrl: string | null;
  status: string | null;
  endpoints: { submit: string };
}

export default function Login({
  identifierField,
  forgotPasswordUrl,
  registerUrl,
  status,
  endpoints,
}: Props) {
  const t = useTranslator();
  const [formRef, focusOnError] = useFocusOnError();

  const { data, setData, post, processing, errors, reset } = useForm({
    identifier: "",
    password: "",
    remember: false,
  });

  function submit(event: FormEvent) {
    event.preventDefault();
    post(endpoints.submit, {
      onError: focusOnError,
      onFinish: () => reset("password"),
    });
  }

  return (
    <AuthLayout
      title={t("Log in")}
      description={t("Enter your details to access your account")}
      status={status}
      footer={
        registerUrl && (
          <>
            {t("Don't have an account?")}{" "}
            <TextLink href={registerUrl}>{t("Register")}</TextLink>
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

        <div className="space-y-1.5">
          <Field
            name="password"
            label={t("Password")}
            type="password"
            autoComplete="current-password"
            value={data.password}
            onChange={(value) => setData("password", value)}
            error={errors.password}
          />
          {forgotPasswordUrl && (
            <div className="text-right text-sm">
              <Link
                href={forgotPasswordUrl}
                className="text-zinc-600 underline underline-offset-4 hover:no-underline dark:text-zinc-400"
              >
                {t("Forgot your password?")}
              </Link>
            </div>
          )}
        </div>

        <Checkbox
          name="remember"
          checked={data.remember}
          onChange={(checked) => setData("remember", checked)}
        >
          {t("Remember me")}
        </Checkbox>

        <Button type="submit" full processing={processing}>
          {t("Log in")}
        </Button>
      </form>
    </AuthLayout>
  );
}
