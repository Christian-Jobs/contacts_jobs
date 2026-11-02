# CJ / upstream 1.x reconciliation

Reviewed 2 November 2026 against upstream `1.x` at `75bd0e6` and CJ readiness
at `b77fb1e`. There are 11 upstream-only commits by ancestry, not 11 missing
patches: CJ's July 2025 reconciliation already contains much of this code.
Keep `cj-1.x-mg1` as the integration target. No changes to the shared `1.x`
branch are proposed, and repository activity does not establish client usage.

| Upstream commit | Decision / evidence in CJ |
| --- | --- |
| `ef9822b` Post-job access | Superseded upstream and already reconciled. Current `PostJob` block matches upstream; retain CJ's distinction between administrative `update` and front-end `modify`, with user/entity cache metadata. Do not restore obsolete organisation membership traversal. |
| `1efe448` Optional workflow modules | Superseded by CJ's event-driven `JobPostingFlowManager` and Commerce subscriber. Do not reintroduce hard-coded `nw_jobs` routes. |
| `a0bd14b` Withdraw operation | Already present in `JobListBuilder`, additionally guarded by entity access in CJ. |
| `12da4a2` D9 compatibility and fixes | PHP/API fixes and entity/form changes already reconciled or superseded by D10/D11 readiness. Keep CJ's View configuration, salary field and access rules; Twig spaceless removal is already in readiness. |
| `29caee9` Base module fixes | User cancellation subscriber, job entity logic, bundle fixes and tests already present. Retain CJ's access checks and optional default Views; do not import upstream Views over site configuration. |
| `201332e` Entity/publication and install fixes | Entity method typing, publication boundary and empty end-time handling already present, as are kernel tests and optional configuration. Do not copy the upstream `status` entity key: neither branch defines that field; publication is derived from dates and withdrawal. |
| `cbd47b4` Composer dependencies | Superseded by current readiness constraints. Keep supported Contacts 2/3 and Commerce 2/3 ranges; no demonstrated need to raise Search API's minimum solely to match upstream. |
| `a47354a` CJ changes brought upstream | Much originates in CJ and is already present. Preserve configurable posting/promotion duration, product/workflow filtering, Stripe handling and order numbering through Commerce number-pattern configuration. Do not replace them with upstream's fixed three months or order-number event subscriber. |
| `7837aae` Custom cancellation route | Ported to CJ's flow manager. Preserves the upstream `contacts_jobs_alter_cancel_route` hook, including hiding the link when cleared. Explicit destination and existing-job links retain precedence. Applies to all CJ flow forms, including before a job exists. |
| `e18f052` Nullable job | Superseded by nullable job arguments in CJ's flow manager/trait. The old `JobProgressTrait` is not used by CJ. |
| `75bd0e6` Drupal 11 compatibility | Already covered: metadata, nullable form arguments, event-first dispatch and payment gateway libraries. CJ retains a fallback for older Commerce gateways and its payment workflow. |

## Deliberate differences

CJ retains structured salaries, organisation/employer flow, posting events,
workflow-specific products, publication/promotion durations, payment intents,
front-end versus administrative permissions and cache invalidation. Switching
to upstream `1.x`, or wholesale cherry-picking its commits, would remove or
change these features. Optional Views and salary configuration are not a safe
substitute for a site data migration.

## Verification

Cancellation regression coverage checks default/custom/disabled links,
pre-creation forms, destination precedence and existing jobs. Run these with
CJ's unit suite and the module's Drupal 10/11 CI matrix. Local verification:
449 unit tests / 797 assertions passed, Drupal/DrupalPractice checks passed for
the changed PHP, and the Drupal 10 cache/container rebuild succeeded. The
remote matrix must pass on this commit before merging. No production payment
or email operations are required for this reconciliation.

Any proposal to make CJ the next shared release remains subject to agreement
with the upstream maintainers. Ask which branches they currently use and
whether newer client work exists before planning that consolidation.
