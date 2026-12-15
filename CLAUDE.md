# Working rules for this repository

Read `README.md` for the architecture, folder responsibilities and tooling. These rules are
not negotiable.

## Strict TDD: RED → GREEN → REFACTOR

1. **RED**: Write the Pest test first. Run it and confirm it fails *for the expected reason*.
   Show the failing output.
2. **GREEN**: Write the minimum implementation. Run the test and confirm it passes.
3. **REFACTOR**: Clean up while staying green. Run the relevant suite again.

- Never skip RED. Never write a feature first and tests afterwards.
- Bug fixes start with a failing regression test that reproduces the bug.
- Test behaviour, not implementation details.
- Run `composer check` (format, PHPStan max, tests) before you call any task done. Never say
  a command passed unless you ran it.

## Code conventions

- `declare(strict_types=1);` in every file. Use explicit types everywhere. Prefer
  constructor promotion, `readonly`, `final` for Actions and DTOs, and backed enums.
- Prefer Laravel's native features. Do not add repositories, services or interfaces unless
  they provide real value (see README "Avoid over-engineering").
- Controllers stay thin. Validation and authorization go in Form Requests. Business
  operations go in `App\Application\Actions\*::handle()`. Responses go through API
  Resources.
- Log through an injected `Psr\Log\LoggerInterface` in Application and Infrastructure code.
- Respect the dependency rules in `tests/Arch/ArchitectureTest.php`. Extend that file when
  you introduce a new convention.
- Never commit secrets. Configuration comes from `config()`, and `env()` is only allowed
  in `config/`.
