const tokens: Record<string, RegExp> = {
  "9": /[0-9]/,
  a: /[a-zA-Z]/,
  "*": /[a-zA-Z0-9]/,
};

/**
 * Formats a value with an Alpine `x-mask` template: `9` a digit, `a` a letter, `*` either, anything else as is.
 * The same steps as Alpine's, so a template gives the same value on the Livewire and the Inertia pages.
 *
 * @example
 * applyMask('12345678909', '999.999.999-99') // '123.456.789-09'
 */
export function applyMask(value: string, mask?: string | null): string {
  if (!mask) {
    return value;
  }

  let output = "";
  let maskIndex = 0;
  let valueIndex = 0;

  while (maskIndex < mask.length && valueIndex < value.length) {
    const char = mask.charAt(maskIndex);
    const token = tokens[char];

    if (token) {
      if (token.test(value.charAt(valueIndex))) {
        output += value.charAt(valueIndex);
        maskIndex++;
      }

      valueIndex++;
    } else {
      output += char;
      maskIndex++;

      // A literal already in the value, typed or from a value masked before, is skipped, not read as data.
      if (value.charAt(valueIndex) === char) {
        valueIndex++;
      }
    }
  }

  return output;
}

/**
 * Masks what the input holds and writes it back, with the caret where it was in the masked value, as Alpine's
 * `x-mask` places it. Unlike Alpine, which leaves the value as it is when one character is deleted until the input
 * loses the focus, it masks every change.
 *
 * @example
 * <input :value="applyMask(value, mask)" @input="value = maskInput($event.target, mask)">
 */
export function maskInput(
  target: HTMLInputElement,
  mask?: string | null,
): string {
  const value = applyMask(target.value, mask);

  if (value !== target.value) {
    const caret = applyMask(
      target.value.slice(0, target.selectionStart ?? target.value.length),
      mask,
    ).length;

    target.value = value;

    // An email input has no caret to place: setSelectionRange() throws on it.
    if (target.selectionStart !== null) {
      target.setSelectionRange(caret, caret);
    }
  }

  return value;
}
