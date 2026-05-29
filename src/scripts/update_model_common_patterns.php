<?php

/**
 * Script to update Product.php import patterns:
 * - Convert import_size to import_size[0..9] array notation
 * - Add row_distinct validation
 * - Shift all subsequent column indexes by +9
 */
$filePath = __DIR__.'/../app/Models/Tenant/Back/Product.php';

if (! file_exists($filePath)) {
    exit("Error: Product.php not found at: $filePath\n");
}

$content = file_get_contents($filePath);

// Pattern to match the common_1 'col' array
$common1Pattern = "/(        'common_1' => \[.*?'col' => \[)(.*?)(\n            \],\n        \],)/s";

// Pattern to match the fuji_common 'col' array
$fujiPattern = "/(        'fuji_common' => \[.*?'col' => \[)(.*?)(\n            \],\n        \],)/s";

/**
 * Process a column array section
 */
function processColArray($colArrayContent, $importSizeIndex, $patternName)
{
    echo "Processing $patternName pattern...\n";

    // Parse the column definitions
    $lines = explode("\n", $colArrayContent);
    $columns = [];
    $currentIndex = null;
    $currentDef = '';
    $inMultiLine = false;

    foreach ($lines as $line) {
        // Match column index line
        if (preg_match('/^\s*(\d+)\s*=>/', $line, $matches)) {
            // Save previous column if exists
            if ($currentIndex !== null) {
                $columns[$currentIndex] = $currentDef;
            }

            $currentIndex = (int) $matches[1];
            $currentDef = $line;
            $inMultiLine = (strpos($line, '],') === false);
        } else {
            // Continuation of multi-line definition
            $currentDef .= "\n".$line;
            if (strpos($line, '],') !== false) {
                $inMultiLine = false;
            }
        }
    }

    // Save last column
    if ($currentIndex !== null) {
        $columns[$currentIndex] = $currentDef;
    }

    echo '  Found '.count($columns)." column definitions\n";
    echo "  import_size is at index $importSizeIndex\n";

    // Build new column array
    $newColumns = [];

    foreach ($columns as $idx => $def) {
        if ($idx === $importSizeIndex) {
            // Convert import_size to import_size[0] with row_distinct
            echo "  Converting import_size at index $idx to import_size[0]\n";
            $newDef = preg_replace(
                "/'name' => 'import_size'/",
                "'name' => 'import_size[0]'",
                $def
            );
            $newDef = preg_replace(
                "/'validation' => 'nullable\|string'/",
                "'validation' => 'nullable|string|row_distinct:import_size'",
                $newDef
            );
            $newColumns[$idx] = $newDef;

            // Add import_size[1] through [9]
            for ($i = 1; $i <= 9; $i++) {
                $newIdx = $importSizeIndex + $i;
                $jpNum = $i + 1;
                echo "  Adding import_size[$i] at index $newIdx\n";
                $newColumns[$newIdx] = sprintf(
                    "                %d => ['name' => 'import_size[%d]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ%d'],",
                    $newIdx,
                    $i,
                    $jpNum
                );
            }
        } elseif ($idx > $importSizeIndex) {
            // Shift subsequent indexes by +9
            $newIdx = $idx + 9;
            echo "  Shifting index $idx -> $newIdx\n";
            $newDef = preg_replace(
                '/^\s*'.$idx.'\s*=>/',
                str_repeat(' ', 16).$newIdx.' =>',
                $def
            );
            $newColumns[$newIdx] = $newDef;
        } else {
            // Keep indexes before import_size unchanged
            $newColumns[$idx] = $def;
        }
    }

    // Sort by index and rebuild content
    ksort($newColumns);
    $result = "\n".implode("\n", $newColumns);

    return $result;
}

// Process common_1 pattern
if (preg_match($common1Pattern, $content, $matches)) {
    echo "\n=== Processing common_1 pattern ===\n";
    $before = $matches[1];
    $colArray = $matches[2];
    $after = $matches[3];

    $newColArray = processColArray($colArray, 2, 'common_1');
    $content = str_replace($matches[0], $before.$newColArray.$after, $content);
    echo "✓ common_1 pattern updated\n";
} else {
    echo "Warning: Could not find common_1 pattern\n";
}

// Process fuji_common pattern
if (preg_match($fujiPattern, $content, $matches)) {
    echo "\n=== Processing fuji_common pattern ===\n";
    $before = $matches[1];
    $colArray = $matches[2];
    $after = $matches[3];

    $newColArray = processColArray($colArray, 4, 'fuji_common');
    $content = str_replace($matches[0], $before.$newColArray.$after, $content);
    echo "✓ fuji_common pattern updated\n";
} else {
    echo "Warning: Could not find fuji_common pattern\n";
}

// Write back to file
if (file_put_contents($filePath, $content)) {
    echo "\n✅ SUCCESS! Product.php has been updated.\n\n";
    echo "Summary:\n";
    echo "========================================\n";
    echo "• import_size converted to array notation\n";
    echo "• Added import_size[0] through import_size[9]\n";
    echo "• Added row_distinct:import_size validation\n";
    echo "• All subsequent column indexes shifted by +9\n";
    echo "========================================\n";
} else {
    exit("Error: Failed to write to Product.php\n");
}
