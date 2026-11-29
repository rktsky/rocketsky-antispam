# Repeated name links (0.5.8)

The new local rule distinguishes repeated links in name fields from ordinary
links in contact messages. A match requires the same extracted explicit web link
(`http://`, `https://` or `www.`) in a recognized name field and a non-name
field. The rule is enabled by default; administrators can switch it off under
**Filter rules**. Privacy-conscious mode leaves this local check available.

The existing adapters use native name field types where available. Generic
plain text fields use a narrow, exact allowlist of provider-defined human-name
labels in the five supported languages. Contact Form 7 uses conventional declared
text tag names. Domain, website and account fields are not inferred from a
partial name-label match. Custom name labels may remain unclassified.

Name-field roles remain request-local metadata alongside the existing selected
content map. They are not persisted or copied into quarantine. The scan is
bounded to thirty fields and eight KiB; no network lookup or external service
is used. Ordinary support URLs and unrelated links do not match. Registration,
checkout, Divi and other technical-only paths remain technical-only.

The rule runs only after the existing technical checks. `name_link` is a fixed
content reason, recognized by the statistics and opt-in quarantine without a
storage-schema change. Native spam folders remain the first review destination
where supported. Existing provider spam notes keep precedence when rules overlap.
Relevant official contracts: [Gravity Forms name fields](https://docs.gravityforms.com/gf_field_name/),
[native spam handling](https://docs.gravityforms.com/gform_entry_is_spam/),
[WordPress data validation](https://developer.wordpress.org/apis/security/sanitizing/).

## Verification on 29.11.2026

- Exact 0.5.8 directory-channel package: 77 files, SHA-256
  `5476806adfc25ef572dbfd0782036c09ae1213bfd9cf3fa3440f134064a53ee9`.
  Runtime commit `caeabadebbb54825762e19f18a521b4c3a0251bd`;
  test-only coexistence correction `1ef7d58bb17aef8127a260827f76efea3e268d18`
  produces the same ZIP bytes.
- Local policy: 34 assertions; integration adapter contracts: 80 and 36
  assertions. Native syntax and configured WPCS pass. The reviewed exception
  inventory remains at 90 annotations, zero ruleset exclusions and zero output
  escaping suppressions. Only three existing annotation contexts and six
  reviewed evidence-file hashes changed; no covered operation or sniff changed.
- Original Gravity Forms 3.2.2 and installed 3.2.3.1 source snapshot, WordPress
  7.1.5 / PHP 8.3.37: all 70 native routing cases pass on each version, including
  generic name labels, typed name overlap, normal support links and disablement.
  Native mail and feed attempts are observed locally; no external delivery.
- Native settings, administrator routing, privacy, quarantine, moderation,
  dashboard and translation checks passed. Browser verification of the actual
  German rules page confirmed default, disable/save and re-enable/save states.
- Original Plugin Check 2.2.0: no warnings or errors, including early runtime
  initialization. All exact package files and checked Core/provider originals
  matched their manifests. Full original-engine reruns for other providers
  were outside this incident's scope; their changed role boundaries have adapter
  contract tests. The separate CF7/Flamingo native suite was not run because
  Flamingo was absent from this fixture.

The general CI run for this change has a separately identified pre-existing
WooCommerce 11.3.1 compatibility test failure. The same assertion was already
failing on the unchanged 0.5.7 commit in the
[23.11.2026 scheduled run](https://github.com/rktsky/rocketsky-antispam/actions/runs/45214240813).
This result does not establish an actual unprotected order. The reported
contact-form incident has no WooCommerce workflow. Resolve the outstanding
WooCommerce compatibility check before a wider release decision.

The private exact-package and deployment checks are retained with the
publication-independent incident evidence. No real contact contents, sender
addresses or credentials are included in this repository.
