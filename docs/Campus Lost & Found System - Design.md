# Campus Lost & Found System — Design

## Product scope

A university system for reporting lost and found items, browsing reports, and coordinating the return of found property. This replaces the earlier campus issue and service-request scope for this application.

## Confirmed workflow

- Both lost-item and found-item reports are supported.
- Signed-in users can browse reports, submit reports, and claim found items.
- A finder publishes a found-item report. Its listing and reporter contact details are visible to signed-in users.
- A person claiming a found item submits a claim identifying why they believe it is theirs.
- Ownership is proved in person at handover; do not upload identity documents or reveal secret identifying details in a public listing.
- The finder marks a found item returned/closed after handing it over.
- Owners can close their own lost-item reports when no longer needed.
- The existing Laravel authentication and administrator foundation is retained.

## Core records

### Item report

- Reporter, report type (`lost` or `found`), title, description, category, event date, campus location, status, optional photo, and timestamps.
- Status starts open. A found report can be marked returned by its finder; a lost report can be closed by its owner. Administrators may moderate reports.
- Item photos are optional and must be served only to signed-in users.
- Reports are searchable and filterable by type, category, location, and status.

### Claim

- A claim belongs to a found report and a signed-in claimant.
- The claimant provides a short private explanation of why the item is theirs. Only the claimant and finder can see claim details.
- A claim is not proof of ownership. The parties verify ownership face-to-face; no online identity-document upload is part of this workflow.
- The finder closes the found report after the handover. Claims cannot be submitted to a returned report.

## Authorization and privacy

- Authentication, email verification, and active-account checks remain required for browsing and all actions.
- Users manage their own reports and claims. Only the finder who created a found report can mark it returned; administrators can moderate.
- Reporter contact information is visible to signed-in users as requested. Claim details remain private to the claimant and finder.
- All mutations are validated and authorized server-side; activity is recorded for report creation, claim submission, and return/closure.

## Initial exclusions

- Anonymous browsing or submissions.
- Automatic lost/found matching.
- Online proof-of-ownership or identity-document collection.
- A staff-mediated claim approval workflow.
