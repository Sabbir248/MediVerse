<?php
// Clear PHP opcache
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "✓ PHP Opcache cleared\n";
}

// Clear APCu if available
if (function_exists('apcu_clear_cache')) {
    apcu_clear_cache();
    echo "✓ APCu cache cleared\n";
}

echo "Cache clearing complete. Refresh your browser.\n";
?>
