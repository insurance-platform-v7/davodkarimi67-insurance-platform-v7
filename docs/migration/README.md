# Migration Mapping Repository

## Current Migration Source

Active database: PostgreSQL
Database: insurance_platform

No independent legacy data source was identified during Day 29 discovery.

## Field Mapping Status

Step 29.6: N/A

Reason:
No independent legacy source or source fields were identified
for source-to-target field mapping.

This status must be reviewed if a legacy source is introduced.

## Data Owner

Business Data Owner: TBD — To Be Confirmed

## Repository Structure

- README.md: Migration source and mapping status
- field-mapping-template.csv: Template for future field mappings

## Mapping Rules

For every future mapping, document:
- Source system
- Source table and field
- Target table and field
- Data type
- Transformation rule
- Validation rule
- Business owner
- Mapping status


## Duplicate Handling Policy

The following strategies are defined for duplicate records:

### 1. Merge
Use only when duplicate records are confidently identified and their data can be safely consolidated.
- Merge requires prior review and approval.
- Preserve relationships with dependent records.
- Do not automatically delete source records.

### 2. Mark
Use when duplicate records must be identified but should not be merged or deleted.
- Keep the original records.
- Mark duplicates for traceability and later review.

### 3. Manual Review
Use when duplicate identity is uncertain or conflicting information exists.
- Do not automatically merge or delete records.
- Refer the records for manual review and an explicit decision.

### Execution Rules
- No automatic destructive duplicate handling is permitted.
- Record all merge, marking, and review decisions.
- No duplicate records were identified during Day 30 Step 30.1.
- Therefore, no merge or marking operation is currently required.

## Data Transformation Rules

Step 30.4: Legacy source-to-target transformation is N/A.

Reason:
No independent legacy data source or source records were identified during Day 29 discovery. Therefore, legacy date-format conversion, code conversion, and status mapping cannot be defined or validated without source-specific information.

Existing internal transformations:
- Persian and Arabic digit normalization is implemented in IranianDigits.
- Policy and Payment date fields use Eloquent datetime casts.
- Policy, Payment, and Claim statuses use internal PHP enums.

Reassessment:
Define and validate source-specific transformation rules when an independent legacy source is identified.

## Migration Tooling Status

Step 30.5: Dedicated data migration tooling has not been implemented.

Findings:
- Laravel Artisan database migration commands are available.
- No dedicated data migration commands were found.
- The app/Console/Commands/Migration directory does not exist.
- No independent legacy data source was identified during Day 29 discovery.

Decision:
No dedicated data migration command is required at this stage because there is no identified legacy source or migration workload.

Future Implementation:
When a legacy source is identified, implement dedicated Laravel Artisan migration commands under app/Console/Commands/Migration.
