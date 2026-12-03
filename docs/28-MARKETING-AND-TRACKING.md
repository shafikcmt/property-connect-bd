# 28 — Marketing pages and tracking

Status: built 2026-12-03 (ADR-0021).

## What exists
| Piece | Where | Notes |
|---|---|---|
| Campaign page | `/c/{project-slug}` | Same facts as the project page, short form beside the photos, call and WhatsApp in the header, no site navigation. `noindex,follow`; canonical points at `/projects/{slug}`. Only for published projects. |
| Ad link helper | Admin → Projects → (published project) → **Ad link** | Copyable link with `utm_source=facebook&utm_medium=paid_social&utm_campaign=<slug>_<date>`. Change the campaign name per ad. |
| Cookie banner | Every public page, only when a Pixel/GA4 ID is set | Accept / Decline equal weight; "Cookie settings" in the footer reopens it. |
| Meta Pixel | Loads after Accept | `PageView` on every page, `ViewContent` on project and campaign pages, `Lead` after a form is sent. |
| Google Analytics 4 | Loads after Accept | Same events (`view_item`, `generate_lead`). |
| Domain verification | Admin → Settings → "Meta domain verification code" | Prints the `facebook-domain-verification` meta tag. |

## Set-up (owner)
1. Create the Facebook Page, Business Manager and ad account.
2. Events Manager → create a Pixel → copy the numeric ID → Admin → Settings → **Meta Pixel ID**.
3. Business Settings → Brand safety → Domains → add the domain → choose the "meta-tag" method → paste only the code into **Meta domain verification code**.
4. Open the campaign page, accept cookies, and check with the "Meta Pixel Helper" browser extension that `PageView` and `ViewContent` fire; send a test enquiry and check `Lead`.
5. Use the **Ad link** as the ad destination.

## Privacy rules
- Nothing is sent to Meta or Google before "Accept". "Decline" is remembered and nothing loads.
- Events carry the project name and the kind of enquiry only; never a name, phone number or email.
- The cookie policy (English and Bangla) lists these tools; keep it in step if a new tool is added.
- Leads are counted in the CRM whatever the visitor chose, through UTM tags saved with the lead.

## Not built (backlog)
Meta Conversions API (server-side events), automatic import of Facebook lead forms, per-ad cost-per-lead in CRM reports, and a consent log.
