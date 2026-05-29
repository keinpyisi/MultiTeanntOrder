# Database and Storage Fixes

## Issues Fixed

### 1. Order to Expense Command - Jobs Not Executing
**Problem**: Orders were queued but not converted to expenses because jobs were dispatched to Redis queue without a worker processing them.

**Fix**: Changed from `dispatch()` to `dispatchSync()` in ProcessOrderToExpenseCommand:
```php
// Before: OrderToExpenseJob::dispatch($tenantDb, $orderId, $userId);
// After:  OrderToExpenseJob::dispatchSync($tenantDb, $orderId, $userId);
```

This executes the job immediately instead of queuing it.

### 2. PostgreSQL "too many clients already" Error
**Problem**: Application reached PostgreSQL's max_connections limit, preventing new database connections.

**Root Causes**:
1. No connection pooling configured
2. Connections not properly closed after use
3. Health checks running frequently without closing connections
4. PostgreSQL default max_connections may be too low (default: 100)

**Fixes Applied**:

#### A. Added Connection Cleanup
[ProcessOrderToExpenseCommand.php](../src/app/Console/Commands/Tenant/ProcessOrderToExpenseCommand.php)
```php
} finally {
    // Disconnect to prevent connection buildup
    DB::connection('tenant')->disconnect();
}
```

#### B. Disabled Sticky Connections for Health Check
[config/database.php](../src/config/database.php)
```php
'health' => [
    // ... other config
    'sticky' => false, // Prevent connection persistence
],
```

## Immediate Solution: Restart Database

To clear stuck connections:

```bash
# Restart PostgreSQL container
docker restart f_order_db

# Wait 10 seconds for restart
sleep 10

# Verify it's running
docker ps | grep f_order_db
```

## Long-term Solution: Increase max_connections

### Check Current Settings

```bash
docker exec f_order_db psql -U user -d f_order -c "SHOW max_connections;"
```

### Increase max_connections (PostgreSQL 17)

Create or edit `docker-compose.yml` or postgres configuration:

```yaml
services:
  db:
    image: postgres:17
    environment:
      POSTGRES_DB: f_order
      POSTGRES_USER: user
      POSTGRES_PASSWORD: password
    command:
      - "postgres"
      - "-c"
      - "max_connections=200"        # Increase from default 100
      - "-c"
      - "shared_buffers=256MB"       # Increase proportionally
      - "-c"
      - "effective_cache_size=1GB"
```

Or create `postgresql.conf`:

```ini
max_connections = 200
shared_buffers = 256MB
effective_cache_size = 1GB
```

### Apply Changes

```bash
# Restart with new config
docker-compose down
docker-compose up -d

# Or restart container
docker restart f_order_db
```

## Monitoring Connections

```bash
# Check active connections
docker exec f_order_db psql -U user -d f_order -c "
SELECT
    count(*) as active_connections,
    (SELECT setting::int FROM pg_settings WHERE name='max_connections') as max_connections,
    (SELECT setting::int FROM pg_settings WHERE name='max_connections') - count(*) as available
FROM pg_stat_activity;
"

# See connections by database
docker exec f_order_db psql -U user -d f_order -c "
SELECT datname, count(*) as connections
FROM pg_stat_activity
GROUP BY datname
ORDER BY connections DESC;
"

# See connections by application
docker exec f_order_db psql -U user -d f_order -c "
SELECT application_name, count(*) as connections
FROM pg_stat_activity
WHERE application_name != ''
GROUP BY application_name
ORDER BY connections DESC;
"
```

## Prevention Best Practices

1. **Always disconnect connections** when done:
   ```php
   try {
       // Do work
   } finally {
       DB::connection('tenant')->disconnect();
   }
   ```

2. **Use connection names carefully** - Each unique connection name can create a new connection:
   ```php
   DB::connection('tenant')->table('orders')->get();
   ```

3. **Avoid connection leaks in loops**:
   ```php
   foreach ($tenants as $tenant) {
       try {
           // Work with tenant
       } finally {
           DB::connection('tenant')->disconnect(); // IMPORTANT!
       }
   }
   ```

4. **Monitor connection usage** regularly

5. **Use PgBouncer** for production (connection pooling middleware)

## Testing the Fixes

```bash
# Test order to expense conversion
docker exec f_order_app php artisan tenants:process-order-to-expense --tenant=fuji --order=9

# Check if expense was created
docker exec f_order_db psql -U user -d tenant_fuji -c "
SET search_path TO fuji, public;
SELECT expense_id, expense_no, title, final_approval_date
FROM expense
WHERE expense_no = 'ORD-2026-00288';
"
```

## Issue 3: Storage Permission Errors

**Problem**: Health checks and cache operations failing with "Permission denied" errors when trying to write to storage directories.

**Root Cause**: Some directories in `storage/` were owned by `root` instead of `www-data`, preventing the web server from writing files.

**Error Message**:
```
file_put_contents(/var/www/html/storage/framework/cache/data/...): Failed to open stream: Permission denied
```

**Fix**:

```bash
# Fix all storage permissions
docker exec f_order_app chown -R www-data:www-data storage/
docker exec f_order_app chmod -R 775 storage/

# Fix bootstrap cache
docker exec f_order_app chown -R www-data:www-data bootstrap/cache/
docker exec f_order_app chmod -R 775 bootstrap/cache/
```

**Or use the convenience script**:

```bash
bash fix_permissions.sh
```

**Prevention**: Avoid running commands that create files as root. Always run artisan commands as the www-data user in Docker:

```bash
# Bad (creates files as root):
docker exec f_order_app php artisan some:command

# Good (if www-data is the default user in container):
docker exec -u www-data f_order_app php artisan some:command
```

**Verify Permissions**:

```bash
# Check storage ownership
docker exec f_order_app ls -la storage/framework/cache/data/ | head -5

# Should show:
# drwxrwxr-x 1 www-data www-data ...
```

## Related Files

- [ProcessOrderToExpenseCommand.php](../src/app/Console/Commands/Tenant/ProcessOrderToExpenseCommand.php)
- [config/database.php](../src/config/database.php)
- [OrderToExpenseJob.php](../src/app/Http/Jobs/OrderToExpenseJob.php)
- [fix_permissions.sh](../fix_permissions.sh) - Permission fix script
