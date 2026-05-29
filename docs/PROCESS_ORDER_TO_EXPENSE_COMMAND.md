# Process Order to Expense Command

## Overview

The `tenants:process-order-to-expense` command manually triggers the order-to-expense conversion job for orders that meet specific criteria. This replicates the automatic logic that runs when an order is fully approved at the last workflow step.

The command extends the `AllTenant` base class, providing multi-tenant support with built-in features like tenant filtering, progress bars, dry-run mode, and automatic transaction handling.

## Purpose

This command is useful for:
- Reprocessing orders that failed automatic expense conversion
- Bulk processing orders that were approved before the expense feature was enabled
- Testing the expense conversion workflow
- Manual intervention when automatic processing fails

## Conditions Checked

The command only processes orders that meet **ALL** of the following conditions:

1. ✅ **Main Category has `import_to_expense` enabled**
   - The order must have a main category
   - That category's `import_to_expense` flag must be `true`

2. ✅ **Order is at the LAST workflow step**
   - The order's current status must be at the final step
   - No next workflow step exists

3. ✅ **ALL products are confirmed**
   - Every product in the order must have confirmation from the current step
   - Checks the appropriate confirmation column based on step permission type:
     - `hq_manager` → `hq_confirmed`
     - `store_manager` → `store_manager_confirmed`
     - `supplier` → `supplier_confirmed`

## Usage

### Basic Usage

Process all eligible orders across all tenants:
```bash
php artisan tenants:process-order-to-expense
```

### Process Specific Tenant

```bash
php artisan tenants:process-order-to-expense --tenant=fuji
```

### Process Multiple Tenants

```bash
# Process only specific tenants
php artisan tenants:process-order-to-expense --only=fuji,lawson

# Process all except specific tenants
php artisan tenants:process-order-to-expense --except=test_tenant
```

### Process Specific Order

```bash
php artisan tenants:process-order-to-expense --order=123
```

### Dry Run (Preview Only)

Preview which orders would be processed without actually dispatching jobs:
```bash
php artisan tenants:process-order-to-expense --dry-run
```

### Specify User ID

Associate the expense with a specific user (default is user ID 1):
```bash
php artisan tenants:process-order-to-expense --user=42
```

### Update Store Prices (Optional)

By default, the command does NOT update StoreMainCategoryPrice (this happens automatically in the job). Use this flag if you need to force-update prices:
```bash
php artisan tenants:process-order-to-expense --update-prices
```

### Error Handling

Continue processing remaining tenants even if one fails:
```bash
php artisan tenants:process-order-to-expense --continue-on-error
```

### Combined Options

```bash
php artisan tenants:process-order-to-expense --tenant=fuji --order=123 --user=5 --dry-run
```

## What the Command Does

When an eligible order is found, the command:

1. **Dispatches OrderToExpenseJob**
   - Queues the job with parameters: `(tenant_db, order_id, user_id)`
   - The job will create the expense record asynchronously

2. **Updates Store Main Category Price (Optional)**
   - Only if `--update-prices` flag is provided
   - Calls `StoreMainCategoryPriceService->updateForOrder()`
   - Updates the used monthly price for affected stores/categories
   - ⚠️ Note: This is usually not needed as the job handles price updates automatically

## Output Example

```
🔄 Processing: fuji

Found 3 order(s) with import_to_expense flag enabled

📦 Order #123 - ORD-2026-00123
   Main Category: レンタル什器 (REN01)
   Workflow Step: Position 3 (LAST STEP)
   Products: 5/5 confirmed (via supplier_confirmed)
   ✅ All conditions met!
   Final Approval Date: 2026-03-15 10:30:00
   🚀 Dispatched OrderToExpenseJob

📦 Order #124 - ORD-2026-00124
   Main Category: レンタル什器 (REN01)
   Workflow Step: Position 2
   ⏭️  SKIP: Not at last workflow step

📦 Order #125 - ORD-2026-00125
   Main Category: レンタル什器 (REN01)
   Workflow Step: Position 3 (LAST STEP)
   Products: 3/5 confirmed (via supplier_confirmed)
   ⏭️  SKIP: Not all products confirmed

✅ Summary for fuji:
  - Processed: 1
  - Skipped: 2

🔄 Processing: lawson
No orders found with import_to_expense enabled

✅ Summary for lawson:
  - Processed: 0
  - Skipped: 0
```

## Dry Run Example

```bash
php artisan tenants:process-order-to-expense --dry-run
```

Output:
```
🔄 Processing: fuji

Found 1 order(s) with import_to_expense flag enabled

📦 Order #123 - ORD-2026-00123
   Main Category: レンタル什器 (REN01)
   Workflow Step: Position 3 (LAST STEP)
   Products: 5/5 confirmed (via supplier_confirmed)
   ✅ All conditions met!
   Final Approval Date: 2026-03-15 10:30:00
   🚀 Dispatched OrderToExpenseJob

✅ Summary for fuji:
  - Processed: 1
  - Skipped: 0

⚠️  DRY RUN MODE - No changes were committed to the database
```

## Common Scenarios

### Scenario 1: Reprocess Failed Orders

If some orders failed to auto-convert to expenses, you can reprocess them:

```bash
# First, find the orders that need reprocessing
# Then process them individually for a specific tenant
php artisan tenants:process-order-to-expense --tenant=fuji --order=123
php artisan tenants:process-order-to-expense --tenant=fuji --order=124
```

### Scenario 2: Bulk Enable Feature

If you just enabled `import_to_expense` for a main category and want to process all past orders:

```bash
# Preview first for specific tenant
php artisan tenants:process-order-to-expense --tenant=fuji --dry-run

# If looks good, run for real
php artisan tenants:process-order-to-expense --tenant=fuji

# Or process all tenants at once
php artisan tenants:process-order-to-expense
```

### Scenario 3: Testing

Test with a single order before bulk processing:

```bash
# Dry run for specific order in specific tenant
php artisan tenants:process-order-to-expense --tenant=fuji --order=123 --dry-run

# If output looks correct, run for real
php artisan tenants:process-order-to-expense --tenant=fuji --order=123
```

### Scenario 4: Process Multiple Tenants Safely

Process multiple tenants with error handling:

```bash
# Continue processing other tenants even if one fails
php artisan tenants:process-order-to-expense --continue-on-error

# Or process specific tenants only
php artisan tenants:process-order-to-expense --only=fuji,lawson --continue-on-error
```

## Troubleshooting

### "No orders found"

This means no orders have main categories with `import_to_expense` enabled. Check:
1. The main category has `import_to_expense = true`
2. Orders are actually linked to that main category

### "SKIP: Not at last workflow step"

The order hasn't reached the final approval step yet. This is expected behavior - expenses should only be created after full approval.

### "SKIP: Not all products confirmed"

Some products in the order haven't been confirmed yet. Check the order details to see which products are pending.

### "Could not determine current workflow step"

The order's status doesn't match any workflow step. This might indicate:
- Workflow configuration issue
- Corrupted order status data
- Manual status changes outside the workflow

## Integration with Automatic Processing

This command uses the **exact same logic** as the automatic processing in `OrderConverter.php`:

- **Automatic**: Triggered when an order is approved at the last workflow step
- **Manual (this command)**: Triggered on-demand by running the command

Both paths:
1. Check the same conditions
2. Update store prices the same way
3. Dispatch the same `OrderToExpenseJob`

## Multi-Tenant Features (AllTenant Base Class)

The command inherits powerful multi-tenant features from the `AllTenant` base class:

### Automatic Transaction Handling
- Each tenant is processed within a database transaction
- In dry-run mode, transactions are automatically rolled back
- On error, changes are rolled back unless `--continue-on-error` is used

### Progress Tracking
- Progress bar shows which tenant is being processed
- Can be disabled with `--no-progress`

### Tenant Filtering
- `--tenant=fuji` - Process specific tenant
- `--only=fuji,lawson` - Process only these tenants
- `--except=test_tenant` - Process all except these

### Error Handling
- By default, stops on first error
- `--continue-on-error` - Continue processing remaining tenants after errors

### Dry Run Mode
- `--dry-run` - Preview changes without committing
- All database changes are rolled back automatically

## Exit Codes

- `0` (SUCCESS): Command completed successfully for all tenants
- `1` (FAILURE): Command encountered an error (unless `--continue-on-error` is used)

## Related Files

- **Command**: `app/Console/Commands/Tenant/ProcessOrderToExpenseCommand.php`
- **Base Class**: `app/Console/Commands/System/AllTenant.php`
- **Job**: `app/Http/Jobs/OrderToExpenseJob.php`
- **Service**: `app/Http/Services/Tenant/Back/Json/StoreMainCategoryPriceService.php`
- **Automatic Logic**: `app/Http/Converters/Tenant/Back/Json/OrderConverter.php` (lines 1162-1178)
- **Models**:
  - `app/Models/Base/Tenant.php`
  - `app/Models/Tenant/Back/Order.php`
  - `app/Models/Tenant/Back/OrderHasProduct.php`
  - `app/Models/Tenant/Back/WorkflowStep.php`

## Notes

- ⚠️ The command respects the `import_to_expense` flag - it will not process orders from categories where this is disabled
- ⚠️ Running this command on already-processed orders may create duplicate expenses - use `--dry-run` first!
- ⚠️ The command does NOT update `StoreMainCategoryPrice` by default (the job handles this automatically). Use `--update-prices` only if you need to force-update prices.
- ⚠️ The `final_approval_date` field is used to calculate `accounting_target_month`. If this field is missing, the command will warn you.
- ✅ The job is queued, so processing happens asynchronously
- ✅ All database updates happen within transactions for data integrity
- ✅ The command extends `AllTenant`, providing automatic tenant context switching, progress tracking, and transaction handling
- ✅ In dry-run mode, all changes are automatically rolled back - safe to test in production
