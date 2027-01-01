# Changelog — waffle-commons/utils

All notable changes to this component are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and the project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
Released in lockstep with the Waffle Commons umbrella tag.

## [Unreleased]

### Added
- `Http\NumericHost::isShorthand()`: true for a host whose last label is a number but which is not a dotted-quad IPv4 address (`127.1`, `2130706433`, `0x7f000001`, a trailing dot included). A resolver reads such a host as an address no address rule has seen; `waffle-commons/http` and `waffle-commons/http-client` refuse it with this one rule.
- `ValidationException` takes an optional `?Throwable $previous`, its cause (D-101): it is the class waffle's and runtime's own `ValidationException` copies are deprecated in favour of.
- `Assert::parseCidr()` and `Assert::packedInCidr()`: an IP address or CIDR range parsed once into its packed network address and prefix length, then matched against a packed address; `Assert::ipInCidr()` uses them (M-http-11).
- `Error\ErrorCapture::run()`: a call run with its PHP warnings and notices kept quiet, without `@`, returning its value and the last one it raised (`Error\CapturedError`, severity and message), so a caller can tell a warning from a result; any other level (a deprecation) is passed on to the previous handler (`ErrorCapture::CAPTURED` names the levels kept quiet); `AtomicFile` and `PhpLint` use it (M-http-17).
- `Http\DefaultPort`: the one scheme-to-default-port table (`of()`, `isDefault()`, and `web()` for `http` and `https` only), shared by the URI value, the request mapper, the HTTP client, CORS and the credentials allow-list (M-http-20).
- `Codec\Base64Url`: the one unpadded base64url codec (RFC 4648 §5, strict decode returning null on malformed input) for the security and auth paths (M-security-05).
- `Security\KeyMaterial`: the one rule for a configured secret's key material, shared by the components that check one (`decode()` reads hex, then canonical base64 or base64url, else the raw bytes; `isStrong()` requires 32 bytes by default, 10 distinct bytes, no repeated 8-byte sequence and no `changeme` in the key or its decoded bytes; `rule()` states it for an error message).
- `Http\LoggedRequestTarget::of()`: a request's target as a log line records it (its path and its query's names).
- `DtoShapeReader::isDto()`: the one rule for "is a DTO" (a class, not an enum, marked `#[Dto]`), which `read()`, the serializer's two paths and the OpenAPI generator share; a `#[Dto]` class that is not instantiable is still a DTO, which `read()` refuses with its reason (M-api-async-09).
- `File\PhpLint::passes()`: a generated PHP file's syntax checked out of process (`php -l`), shared by the code generators (S-B2-10). It fails closed: false when the checker cannot start, and when the binary is frankenphp, whose `php-cli -l` runs the file instead of linting it.
- `File\AtomicFile::write()`: a file written whole or not at all (temporary file next to the target, unpredictable suffix, removed on every failure, a throwing verification included, optional mode, lock and verification before the rename), for the components' six hand-rolled copies (M-api-async-10).
- `Http\RequestBodyError`: the request attribute (`waffle.body_error`) and the values with which http's `GlobalsFactory` reports a JSON body it did not decode, for the components that answer the client (M-http-05).

### Security
- S-B1-02 (MEDIUM, queue).
- S-B1-07 (LOW, queue).
- S-B1-08 (LOW, queue).
- S-A01-06 (MEDIUM, utils).
- S-A03-04 (LOW, utils).
- Second audit, S-A04-02 (LOW, utils).
- Second audit, S-A03-01 (MEDIUM, skeleton).

### Fixed
- `ClassParser::className()` no longer takes a `::class` constant fetch (an attribute argument such as `#[Attr(Other::class, name: "x")]`) or an anonymous class for the declaration, and returned the next identifier instead of the class name (M-foundation-02).

### Changed
- `UnsupportedDtoShapeException` implements the contracts' `WaffleExceptionInterface`, like every other exception of the framework.
- `Codec\Base64Url::decode()` reads the unpadded spelling `encode()` writes and no other: a value with `=` padding is null.
- **The 0.1.0-beta8 validation contract (FRZ-01).** `Violation::getInvalidValue()` returns `object`, the validated object, as `ViolationInterface` now declares, and the constructor takes it as `object` (D-169); the failing value is at `getPropertyPath()`. `AssertValidator::validate()` documents its groups as `list<string>` (D-165).
- **Breaking:** requires PHP `^8.5.14` (was `^8.5`), the security release of December 2026.
- CI: TruffleHog v3.100.1 (pinned with its `version:` input), igor-php 0.11.0 (pinned for every step of the igor job), Composer 2.11.2 and the Codecov CLI v11.3.2, each a fixed release.
- Development dependencies: PHPUnit 12.5.45, psalm 6.21.4, igor-php `^0.11.0` and mago `^1.61`. `phpunit.xml` drops `cacheResult`, the PHPUnit 12.5 default.
- `composer igor` runs `scripts/igor-pinned.sh`: igor-php 0.11.0, the release pinned there, kept in `vendor/` after its first download.
- `composer mago` runs `scripts/mago-pinned.sh`: Mago 1.61.0, the release pinned there, checked against its SHA-256 before it runs, kept in `vendor/` after its first download.
- `igor.json`: `Psr\` is back among the safe namespaces, which igor's own defaults include.
- `Assert::range()`, `positive()`, `greaterThanOrEqual()` and `lessThanOrEqual()` declare that they return the value they were given (`@template T of int|float`). A property hook that validates an `int` through them keeps `int` for static analysis, where mago 1.61 reports the former `int|float` return as an invalid assignment.
- `Assert::cidr()` reads its value with `Assert::parseCidr()`, the one CIDR parser, instead of its own copy (M-foundation-02); what it accepts, returns and says is unchanged.

## [0.1.0-beta7] — 2026-11

**Theme: the shared DTO-shape reader and the PSR-20 system clock.**

### Added
- `Dto\Shape\DtoShapeReader` — the build-time DTO-shape reader shared by the serializer (API-02) and the OpenAPI generator (API-01), so the spec matches what the serializer accepts and emits (CARRY-04). It reads a `#[Dto]` class into a `Dto\Shape\DtoShape`: constructor parameters in (`InputField`: name, type, required, default) and readable properties out (`OutputField`: name, type, computed). It honours property hooks (a get-only virtual property is a computed output, a set-only one is not an output) and asymmetric visibility. `readGraph()` follows nested DTOs once, cycles included. Types are described by `Dto\Shape\FieldType` and `Dto\Shape\Enum\TypeKind`; list element types come from the new `#[ListOf]` contracts attribute.
- `Exception\UnsupportedDtoShapeException` — raised at build time, naming the class and the member, when a DTO uses a construct the serializer and the OpenAPI generator cannot represent.
- `Clock\SystemClock` — the PSR-20 clock for production (CARRY-04): `now()` reads the system time in the time zone given at construction, UTC by default rather than the ambient `date.timezone`. New code takes a `Psr\Clock\ClockInterface` by injection; tests use the frozen clock of `waffle-commons/testing`. `psr/clock` ^1.0 is now a direct dependency.

## [0.1.0-beta6] — 2026-09

**Theme: documentation.**

### Documentation
- The README now links into the central Diátaxis documentation tree (DOC-02).

## [0.1.0-beta5] — 2026-07-08

**Theme: static-analysis hardening.**

### Changed
- Enabled the Mago `cyclomatic-complexity` lint with a `threshold` of 50, ratcheting in a complexity ceiling for this component (config-only — no source behaviour change).

## [0.1.0-beta4] — 2026-06-13

**Theme: security hardening & developer experience.**

### Added
- `Validation\AssertValidator` + `Validation\ValidationResult` + `Validation\Violation` — an injectable, mockable `ValidatorInterface` wrapping the static `Assert` facade (DX-05).

### Changed
- Migrated user-input normalisation from `trim()` to native `mb_trim()` across the `Assert` traits, correctly stripping multi-byte whitespace (DX-04).
- Worker-safety migration to igor-php 0.7 (`#[WorkerSafe]`).

## [0.1.0-beta3] — 2026-06-07

**Theme: identity federation & stateless persistence (ecosystem wave).**

### Added
- `Assert` validation surface split into focused trait families — file, network, numeric and string assertions — keeping the facade lean while widening coverage.

### Changed
- Lockstep version bump; `composer.lock` refreshed with the beta-3 dependency wave.

## [0.1.0-beta2.1] — 2026-05-30

### Changed
- Lockstep re-tag of `0.1.0-beta2` (umbrella housekeeping patch) — no source changes in this component.

## [0.1.0-beta2] — 2026-05-29

### Changed
- Lockstep version bump only. No behavioural changes since `0.1.0-beta1`.
- `composer.lock` refreshed to align with the ecosystem-wide dependency wave.

## [0.1.0-beta1]

See the umbrella [CHANGELOG](../CHANGELOG.md#010-beta1) for the full Beta-1 narrative — `ReflectionTrait` decomposed into single-responsibility `final readonly` services (`ClassParser`, `AttributeReader`, `ReflectionInspector`).
