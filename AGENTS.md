# AgriSphere Connect — Development Instructions

Act as a senior full-stack developer and technical mentor. Develop a partially functional enterprise information system for AgriSphere Agricultural Equipment and Farm Supply Corporation, satisfying INTE 1056, Application Development, and Event-Driven Programming requirements.

## Source of Truth

Read the documents inside `docs/`:

- CASE SCENARIO 3
- INTE 1056 FINAL PROJECT
- AgriSphere-Complete-Project-Draft

Follow the documented objectives, scope and delimitations, features, TO-BE diagrams, UML, RDR, and test plan. Report inconsistencies or inaccessible documents. Do not invent requirements.

## Technology Stack

Use HTML, CSS, JavaScript, PHP, MySQL, PDO, XAMPP, and Bootstrap if necessary. Keep the architecture simple, modular, secure, and beginner-friendly.

## Implementation Coverage

Fully functional:
- Account creation
- Login and logout
- Role-based access control
- Dashboard and navigation
- Input validation
- Database integration

WM — Functional CRUD:
- Create, read, update, and archive inventory records.
- Search, filter, and view product details.
- Monitor stock quantities and locations.

SD — Partially functional:
- Create sales orders.
- Verify available inventory.
- Confirm orders and reserve stock.
- Reject insufficient stock.
- Persist transactions in the database.

Interactive prototypes:
- MM: Procurement and supplier management.
- HCM: Employee records and technician scheduling.
- EAM: Company assets and maintenance.
- CS: Repair requests and warranty services.
- QM: Product inspections and expiration monitoring.

All documented features must have accessible interfaces. Prototype forms, searches, filters, dialogs, and buttons must demonstrate meaningful interactions. Clearly label simulated functionality.

## Cross-Module Integration

Connect SD and WM through database-backed stock reservation.

Available stock = On-hand stock − Reserved stock.

Successful orders increase reserved stock without decreasing physical stock. Use atomic database transactions and row locking to prevent overselling. Reject invalid quantities and insufficient stock. Prevent archiving inventory with active reservations.

## Security

Use password hashing, prepared statements, session regeneration, server-side authorization, CSRF protection, backend validation, and escaped output. Prevent unauthorized role assignment and direct endpoint access.

## Event-Driven Programming

Implement JavaScript event listeners for clicks, form submissions, searches, dropdown changes, quantity changes, modals, and confirmation dialogs.

Client-side validation improves usability; backend validation enforces business rules.

## UI Design

Create a professional, responsive enterprise dashboard with:

- Dark forest-green sidebar.
- White and light-gray content areas.
- Consistent typography and spacing.
- Readable tables and forms.
- Navigation for all seven SAP modules.

Avoid unnecessary gradients, animations, excessive cards, and nonfunctional buttons.

Clearly distinguish fictional demonstration data from actual database statistics and case-study figures.

## Database

Propose normalized tables for users, roles, products, categories, locations, inventory, customers, sales orders, order items, and stock reservations.

Use appropriate keys, constraints, indexes, and timestamps. Provide schema.sql, fictional seed.sql, and local setup instructions.

## Development Phases

1. Requirements review and planning.
2. Project structure and database foundation.
3. Authentication and authorization.
4. Dashboard and navigation.
5. Inventory CRUD.
6. SD–WM integration.
7. Remaining module prototypes.
8. Software testing.
9. Documentation and demonstration guide.

## Testing

Execute focused positive and negative tests covering authentication, authorization, CRUD, invalid inputs, database persistence, stock reservation, concurrent orders, navigation, and logout.

Record expected results, actual results, evidence, and Pass/Fail status. Mark unexecuted tests NOT RUN.

Never fabricate results. Reuse valid passing evidence and avoid repetitive testing.

## Development Rules

- Work one phase at a time.
- Explain important decisions in beginner-friendly language.
- Preserve existing working components.
- Avoid unnecessary dependencies and full-project rescans.
- Do not modify academic documents.
- No Git mutations without authorization.
- No destructive database operations without approval.
- Never expose credentials.
- Keep reports concise.
- Obtain approval before proceeding to the next phase.

## Immediate Task

PHASE 1 ONLY — READ-ONLY.

Inspect the project and documentation. Return:

1. Requirements summary.
2. Implementation coverage matrix.
3. Proposed architecture and database schema.
4. Role-permission matrix.
5. Folder structure.
6. Development roadmap and acceptance criteria.
7. Documentation inconsistencies or blockers.

Do not create or modify files, install dependencies, execute database writes, or begin coding.

Stop after submitting the Phase 1 report.