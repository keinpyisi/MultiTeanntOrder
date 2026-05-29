#!/bin/bash
# Fix Laravel storage and cache permissions
# Run this after any operation that creates files as root

echo "🔧 Fixing Laravel permissions..."

# Fix storage directory
docker exec f_order_app chown -R www-data:www-data storage/
docker exec f_order_app chmod -R 775 storage/

# Fix bootstrap cache
docker exec f_order_app chown -R www-data:www-data bootstrap/cache/
docker exec f_order_app chmod -R 775 bootstrap/cache/

echo "✅ Permissions fixed!"
echo ""
echo "Verifying..."
docker exec f_order_app ls -la storage/framework/cache/data/ | head -5
