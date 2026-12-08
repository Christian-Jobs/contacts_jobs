# Christian Jobs — Contacts Jobs fork

Maintained application fork of [Drupal Contacts Jobs](https://www.drupal.org/project/contacts_jobs), migrated from the public [FreelyGive GitLab fork](https://gitlab.com/freelygive/drupal/contacts_jobs).

The application consumes **`cj-1.x-mg1`**, using Composer package `drupal/contacts_jobs` with the existing `1.x-dev` alias. The branch history is preserved. The original GitLab repository remains available; GitHub is the maintained source for Christian Jobs. Drupal.org remains the upstream project and issue tracker.

This branch includes the Drupal 11/Commerce 3 readiness work and the payment fixes previously applied by the application through Composer patches:

- Honour one-off card consent: only attach reusable payment methods to a Stripe customer.
- Use the Commerce Stripe attributes argument for saved-card PaymentIntents, preserving `capture_method=manual`.

These changes preserve the payment-form code already tested in Christian Jobs 7.2.0-alpha.1. New gateway/API work remains in the application and Commerce Stripe integration; this module does not switch gateways or change account-wide Stripe settings.

The Christian Jobs application CI installs the locked commit and runs module unit/readiness tests plus installed-gateway and full-configuration checks. Changes here should be validated with that application before updating its lock file. Do not advance the application dependency merely by moving this branch.
