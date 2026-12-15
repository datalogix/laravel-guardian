# Brazilian identifiers

Brazilian identifiers for Laravel Guardian: log in with a CPF or a CNPJ, and their validation rules.

## Installation

```bash
composer require datalogix/laravel-guardian-br
```

There is no plugin to add: choose the identifier of the fortress.

```php
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianBr\Enums\BrazilianIdentifier;

Guardian::registerFortress(Fortress::make()->product()->default()->identifierType(BrazilianIdentifier::Cpf));
```

The users table needs the `cpf` or `cnpj` column. Registration also asks for the e-mail, kept in the `email` column.

## Identifiers

| Case                        | Value  | Kept as                                                      |
| --------------------------- | ------ | ------------------------------------------------------------ |
| `BrazilianIdentifier::Cpf`  | `cpf`  | The 11 digits                                                |
| `BrazilianIdentifier::Cnpj` | `cnpj` | The 14 characters, with letters (alphanumeric) in upper case |

Users may type them with or without punctuation. Whoever registers with a [social account](oauth.md) is asked for it.

## Validation rules

They check the check digits, with or without punctuation:

```php
use Datalogix\GuardianBr\Rules\Cnpj;
use Datalogix\GuardianBr\Rules\Cpf;

$request->validate(['cpf' => ['required', new Cpf], 'cnpj' => ['nullable', new Cnpj]]);
```

## Phone numbers

With the [two-factor plugin](two-factor.md), a mobile number typed without the country code is taken as Brazilian (`55`). Set `GUARDIAN_TWO_FACTOR_PHONE_COUNTRY_CODE`, or `phoneCountryCode` on a fortress, for another country.

## Documentation

- [Publishing](../plugins.md#publishing): `guardian-br-lang`
