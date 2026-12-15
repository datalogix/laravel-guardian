export type Translator = (
  key: string,
  replace?: Record<string, string | number>,
) => string;

const ucfirst = (value: string) =>
  value.charAt(0).toUpperCase() + value.slice(1);

/**
 * The `t()` of `useTranslator()` over the lines `getLines` returns, read on each call so a visit that brings other
 * lines uses them. A key with no line is shown as it is: the English text is the key.
 *
 * @example
 * const t = makeTranslator(() => lines)
 *
 * t('Choose a plan, :name', { name: user.name })
 */
export function makeTranslator(
  getLines: () => Record<string, string> | undefined,
): Translator {
  return (key, replace = {}) => {
    const line = getLines()?.[key] ?? key;
    const values = new Map<string, string>();

    // Like Laravel: `:Name` and `:NAME` give the value capitalized and in upper case.
    for (const [name, value] of Object.entries(replace)) {
      values.set(ucfirst(name), ucfirst(String(value)));
      values.set(name.toUpperCase(), String(value).toUpperCase());
      values.set(name, String(value));
    }

    if (values.size === 0) {
      return line;
    }

    // The longest first and in one pass, like Laravel: :count would otherwise eat into :count_total, and a value
    // with a placeholder in it, like an e-mail typed, is not replaced again.
    const names = [...values.keys()].sort((a, b) => b.length - a.length);
    const pattern = new RegExp(
      `:(${names.map((name) => name.replace(/[.*+?^${}()|[\]\\]/g, "\\$&")).join("|")})`,
      "g",
    );

    // The pattern only matches the names of the values.
    return line.replace(pattern, (_, name: string) => values.get(name)!);
  };
}
