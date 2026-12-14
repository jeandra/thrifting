# AGENTS.md

## Project Overview

This repository contains a production-ready thrift fashion e-commerce website inspired by the public shopping flow of Make Them Jealous (MTJ), without copying its branding, assets, content, or implementation.

The store focuses on unique thrift, reworked, limited-drop, and one-of-one products. The application must prioritize trust, accurate product information, safe checkout, mobile usability, and operational reliability.

## Product Decisions

- Framework: Laravel monolith.
- Language: PHP 8.4+ and TypeScript only when JavaScript behavior requires it.
- Rendering: Blade + Livewire for interactive server-rendered UI.
- Styling: Tailwind CSS with Alpine.js for small client-side interactions.
- Database: PostgreSQL in production.
- Cache, queues, locks, and rate limiting: Redis.
- Authentication: Laravel Fortify/Breeze-compatible Laravel authentication.
- Authorization: Laravel Policies/Gates and explicit admin permissions.
- Payment gateway: Midtrans only.
- Storage: S3-compatible object storage for product images and media.
- Deployment: Nginx, PHP-FPM, HTTPS, Supervisor queue workers, scheduled Laravel tasks.

Do not introduce a separate SPA, microservice, or second payment provider unless the project owner explicitly requests it.

## User Types

### Guest

Guests can:

- Browse the home page, collections, search results, product pages, policies, and contact page.
- Add available products to the cart.
- Start checkout.
- Register or log in during checkout.

### Customer

Customers can:

- Manage their profile and shipping addresses.
- View order history and order details.
- View payment and shipping status.
- Track shipped orders.
- Request support through the published contact channel.

### Admin

Admins can:

- View dashboard metrics.
- Manage products, media, categories, collections, and inventory.
- Manage orders, payment state, shipping status, and tracking numbers.
- View customers.
- Manage discounts and promotional content.
- Review audit logs.

Admin access must be protected by authentication, authorization, CSRF protection, rate limiting, and a separate admin navigation area. Never rely only on hiding admin links in the UI.

## Core Public Routes

The public experience should follow this high-level flow:

```text
Home
  -> Collection / search
    -> Product detail
      -> Cart
        -> Checkout
          -> Midtrans payment
            -> Order confirmation
              -> Customer order tracking
```

Expected public areas:

- Home
- Collections/categories
- Search, filter, and sort
- Product detail
- Cart
- Checkout
- Login
- Registration
- Forgot/reset password
- Customer account
- Customer orders and order detail
- Shipping/tracking information
- Contact
- Privacy, refund, shipping, and terms pages

The design may take inspiration from MTJ's editorial streetwear presentation, limited-drop messaging, category navigation, product storytelling, and fulfillment information. It must remain visually and technically original.

## One-of-One Product Rules

A product may be one-of-one or have a limited quantity.

Each product should support, where applicable:

- Title and slug
- Description
- Price and compare-at price
- Product images and optional video
- Category/collection
- Brand/source
- Size label and actual measurements
- Material
- Color
- Condition grade
- Defects or visible flaws
- Care instructions
- Shipping information
- Availability and quantity
- Published/unpublished state
- SEO title, description, and image

For one-of-one items:

- Quantity must be represented and enforced server-side.
- Sold-out products must not remain purchasable.
- Product pages must clearly state when an item is unique or limited.
- Product descriptions must disclose flaws honestly.
- Product images must show important defects when relevant.
- Recommendations should prefer available products and must not be dominated by sold-out items.

## Inventory and Reservation

Never trust the browser for stock availability.

When a checkout begins:

1. Validate that every cart item still exists and is purchasable.
2. Lock the relevant inventory rows in a database transaction.
3. Create a short-lived reservation or pending order.
4. Prevent another customer from reserving the same one-of-one item.
5. Release expired reservations through a scheduled job.
6. Decrease permanent inventory only according to the approved order/payment transition.

Use PostgreSQL transactions and row-level locks. Redis locks may supplement database locking but must not replace database correctness.

Inventory operations must be idempotent. A repeated webhook, retry, browser refresh, or admin action must never reduce stock twice.

## Order and Payment States

Keep payment status and order status as separate fields.

Recommended payment states:

```text
pending
paid
failed
denied
expired
cancelled
refunded
partially_refunded
```

Recommended order states:

```text
pending_payment
paid
processing
packed
shipped
delivered
cancelled
refunded
```

Only valid state transitions are allowed. State changes must be implemented in a service/domain layer rather than scattered across controllers and views.

## Midtrans Production Rules

Midtrans is the only supported payment gateway.

- Keep server key, client key, merchant credentials, and webhook configuration in environment variables.
- Never expose the Midtrans server key in Blade, Livewire payloads, JavaScript, logs, or API responses.
- Keep Sandbox and Production credentials completely separate.
- Use HTTPS for all production payment and webhook endpoints.
- Create the local order before requesting a payment token.
- Generate a stable internal order number and map it to the Midtrans order ID.
- Validate the cart total on the server before creating a transaction.
- Never mark an order as paid based only on frontend callbacks or the Snap popup result.
- Verify Midtrans notifications using the documented signature/hash mechanism and server-side transaction lookup where required.
- Validate the Midtrans order ID, transaction amount, status, fraud status, and local order state.
- Make notification handling idempotent. Duplicate callbacks must return safely without duplicating stock changes, emails, or fulfillment actions.
- Persist raw notification metadata only after removing or protecting sensitive values.
- Queue slow webhook side effects such as email, invoice generation, and fulfillment notifications.
- Return a successful webhook response only after the notification has been safely accepted/persisted.
- Do not store card numbers, CVV, or other prohibited payment credentials.
- Do not allow arbitrary client-supplied redirect URLs.
- Provide a safe payment retry flow for failed, denied, cancelled, or expired transactions.
- Reconcile unresolved pending transactions through a scheduled job and Midtrans status checks.

Minimum payment tests:

- Successful payment/settlement
- Pending payment
- Denied payment
- Expired payment
- Cancelled payment
- Duplicate notification
- Invalid signature
- Wrong amount
- Wrong order ID
- Delayed notification
- Payment retry
- Refund
- Concurrent checkout for the same one-of-one item

## Authentication and Accounts

- Use Laravel's established authentication primitives.
- Hash passwords using Laravel's supported password hashing.
- Validate email and password server-side.
- Add login throttling and password reset protection.
- Use email verification if required by the production policy.
- Do not reveal whether an email exists during password-reset requests.
- Protect customer order pages with authorization policies.
- Customers must only access their own orders, addresses, and profile data.
- Admin accounts must not share customer permissions.
- Add 2FA for admin accounts when the chosen Laravel authentication stack supports it.
- Do not log passwords, reset tokens, Midtrans keys, authorization headers, or payment secrets.

## Admin Dashboard

The admin area should provide:

- Summary: sales, pending payments, low stock, recent orders.
- Product CRUD with validation and image management.
- Publish/unpublish controls.
- Explicit one-of-one/limited quantity controls.
- Order search and filters.
- Payment status with Midtrans reference and notification history.
- Fulfillment status and shipment tracking.
- Customer lookup without exposing unnecessary sensitive data.
- Discount/promotion management.
- Audit trail for important admin actions.

Admin actions must use Form Requests, Policies/permissions, transactions where needed, and clear success/error feedback. Destructive actions require confirmation and should be soft-deleted or auditable when appropriate.

## Database and Data Integrity

- Use migrations for every schema change.
- Add foreign keys, unique constraints, indexes, and appropriate check constraints.
- Store money as integer minor units or a clearly defined decimal representation; never use floating-point arithmetic for prices.
- Store timestamps in UTC and format them for the customer timezone at the presentation layer.
- Use immutable order/payment event records where useful for reconciliation.
- Use unique identifiers for internal orders, Midtrans transactions, webhook events, and inventory reservations.
- Avoid deleting products that are referenced by historical orders; archive or soft-delete them instead.
- Use eager loading deliberately and prevent N+1 queries.

## Frontend and UX Rules

- Mobile-first; test at 360px, 390px, 414px, 768px, and desktop widths.
- Keep primary actions visible: Add to cart, Checkout, Login, and payment continuation.
- Do not show an automatic region popup that blocks the first product interaction unless it is strictly required. If market selection is required, it must have a close/dismiss path, proper dialog semantics, keyboard support, and no mobile overflow.
- Product pages must show price, availability, measurements, condition, flaws, shipping expectations, and return policy before checkout.
- Never use fake scarcity, fake visitor counts, or misleading urgency.
- Do not use dead links such as `href="#"` for real navigation.
- Every loading, empty, success, and error state must be intentional.
- Show clear cart and payment feedback.
- Use accessible labels, focus states, semantic headings, keyboard navigation, and sufficient color contrast.
- Images require useful alt text unless genuinely decorative.
- Avoid layout shift by reserving image dimensions.
- Keep third-party scripts deferred and minimal.

## SEO and Content

- Each indexable page needs a unique title and meta description.
- Use one meaningful H1 per page.
- Use canonical URLs.
- Use HTTPS image URLs in Open Graph metadata.
- Add Product and Breadcrumb structured data where accurate.
- Do not index admin, cart, checkout, internal tools, or private account pages.
- Do not publish test collections, placeholder copy, or internal labels.
- Shipping, refund, privacy, terms, and condition policies must be visible and consistent with actual operations.

## Security Rules

- Validate and authorize every mutation server-side.
- Use CSRF protection for browser forms and Livewire actions.
- Escape output by default; sanitize approved rich text.
- Validate upload MIME type, size, dimensions, and storage path.
- Never trust filenames or user-provided paths.
- Rate-limit login, password reset, contact, search abuse, checkout creation, and webhook endpoints as appropriate.
- Use secure, HTTP-only, SameSite cookies in production.
- Do not expose stack traces or secrets in production responses.
- Keep dependencies patched and run security checks before release.
- Verify webhooks with signatures; do not secure them by obscurity alone.

## Queues, Jobs, and Scheduling

Use queues for:

- Midtrans webhook side effects
- Order/payment notification emails
- Image processing
- Invoice generation
- Shipment notifications
- Reconciliation tasks

Use the scheduler for:

- Expired inventory reservations
- Pending payment reconciliation
- Failed job monitoring/cleanup
- Abandoned cart cleanup if enabled

Jobs must be retry-safe and idempotent. Configure failed-job storage and alerting in production.

## Testing Requirements

Before declaring a feature complete:

- Add feature tests for public flows.
- Add authentication and authorization tests.
- Add unit/service tests for inventory and payment state transitions.
- Add Midtrans notification tests using signed fixtures, without real production charges.
- Test duplicate callbacks and concurrent inventory attempts.
- Test validation and unauthorized access.
- Test responsive critical paths where practical.
- Run formatting, static analysis, migrations on a clean database, and the full automated test suite.

Minimum release smoke test:

```text
Guest home -> collection -> product -> cart
Customer register/login -> checkout -> Midtrans sandbox -> order status
Duplicate/invalid webhook -> no duplicate payment or stock change
Admin login -> product -> order -> shipping update
Customer -> only own order visible
Mobile viewport -> no horizontal overflow on primary pages
```

## Environment and Deployment

Required production configuration must be documented without committing secrets:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://...`
- PostgreSQL connection
- Redis connection
- Queue connection
- S3-compatible storage
- Midtrans production server/client credentials
- Mail provider
- Webhook signing/configuration values

Never commit `.env`, API keys, private certificates, dumps containing customer data, or production payment payloads.

Deployments should include:

1. Backup and migration plan.
2. Dependency installation with locked versions.
3. Config/cache rebuild.
4. Queue worker restart.
5. Scheduler verification.
6. Health check.
7. Payment/webhook smoke test in the intended environment.
8. Rollback plan.

## Code Organization

Prefer thin controllers and Livewire components. Put complex behavior into named services/actions, for example:

```text
app/Actions/Checkout/CreateOrder.php
app/Actions/Inventory/ReserveStock.php
app/Actions/Payments/CreateMidtransTransaction.php
app/Actions/Payments/HandleMidtransNotification.php
app/Services/Payments/MidtransClient.php
app/Policies/OrderPolicy.php
app/Jobs/ReconcilePendingPayment.php
```

Use Form Requests for input validation, Policies for authorization, Resources/DTOs for stable boundaries, and Events/Listeners for decoupled side effects.

Do not put payment, inventory, or authorization logic directly in Blade templates.

## Working Rules for Agents

- Inspect the existing project before changing files.
- Preserve user work and avoid destructive rewrites.
- Follow the current Laravel conventions and existing naming style.
- Keep changes focused; do not add dependencies without a reason.
- For production payment or inventory changes, add tests before implementation when practical.
- Never claim a feature works without running the relevant verification.
- Report commands run, tests passed/failed, and known limitations.
- Treat the MTJ site as design research only. Do not copy its logo, text, images, source code, or distinctive assets.
