import { usePage } from "@inertiajs/react";
import { makeTranslator, type Translator } from "./translator";
import type { GuardianPageProps } from "./types";

/**
 * The `t()` of the page: translates with the lines the page got, replacing `:name`, `:Name` and `:NAME` like Laravel.
 * It has no plural forms: write one line for each case.
 *
 * @example
 * const t = useTranslator()
 *
 * t('Choose a plan, :name', { name: user.name })
 */
export function useTranslator(): Translator {
  const page = usePage<GuardianPageProps>();

  return makeTranslator(() => page.props.translations);
}
