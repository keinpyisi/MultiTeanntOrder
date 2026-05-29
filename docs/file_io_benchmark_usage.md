# File I/O Benchmark Logging - Usage Guide

## Quick Start

### 1. Enable in .env

```bash
FILE_IO_BENCHMARK_ENABLED=true
FILE_IO_BENCHMARK_THRESHOLD_MS=0       # Log all operations (set higher to log only slow ops)
FILE_IO_BENCHMARK_LOG_LEVEL=info
```

### 2. Usage Examples

#### Option A: Using Storage::benchmark() Macro (Recommended for Storage operations)

```php
use Illuminate\Support\Facades\Storage;

// Benchmark a Storage read operation
$content = Storage::benchmark(
    fn() => Storage::disk('backend')->get('path/to/file.json'),
    'storage_get',
    'path/to/file.json',
    ['disk' => 'backend']
);

// Benchmark a Storage write operation
Storage::benchmark(
    fn() => Storage::disk('backend')->put('path/to/file.json', $data),
    'storage_put',
    'path/to/file.json',
    ['disk' => 'backend', 'size_bytes' => strlen($data)]
);
```

#### Option B: Using Helper Functions (For direct file I/O)

```php
// Drop-in replacements for native PHP functions
$content = benchmark_file_get_contents('/path/to/file.txt');
benchmark_file_put_contents('/path/to/file.txt', $data);

// File handle operations
$handle = benchmark_fopen('/path/to/file.txt', 'r');
$data = benchmark_fread($handle, 1024);
benchmark_fwrite($handle, $data);
```

#### Option C: Using FileIOBenchmark Class Methods

```php
use App\Support\FileIOBenchmark;

// Storage operations
$content = FileIOBenchmark::benchmarkStorageRead('backend', 'path/to/file.json');
FileIOBenchmark::benchmarkStorageWrite('backend', 'path/to/file.json', $data);
FileIOBenchmark::benchmarkStorageDelete('backend', 'path/to/file.json');
$exists = FileIOBenchmark::benchmarkStorageExists('backend', 'path/to/file.json');

// Wrap custom operations
FileIOBenchmark::wrapStorageOperation(
    fn() => Storage::disk('backend')->copy($from, $to),
    'storage_copy',
    $from,
    ['disk' => 'backend', 'to' => $to]
);
```

## Log Output Format

Logs are written to `storage/logs/file_io_benchmark.log`:

```
[2026-02-17 14:20:35] local.INFO: File I/O operation {"operation":"storage_get","path":"test/file.json","duration_ms":12.45,"tenant":"fuji","type":"storage","disk":"backend"}
[2026-02-17 14:20:36] local.INFO: File I/O operation {"operation":"file_put_contents","path":"/tmp/test.txt","duration_ms":5.23,"tenant":"fuji","type":"direct_file_io","size_bytes":1024}
```

## Configuration Options

| Variable | Default | Description |
|----------|---------|-------------|
| `FILE_IO_BENCHMARK_ENABLED` | `false` | Enable/disable benchmarking |
| `FILE_IO_BENCHMARK_THRESHOLD_MS` | `0` | Only log operations slower than this (ms) |
| `FILE_IO_BENCHMARK_LOG_LEVEL` | `info` | Log level (debug, info, warning, error) |

## Performance Tips

1. **Use threshold filtering in production**: Set `FILE_IO_BENCHMARK_THRESHOLD_MS=100` to only log slow operations
2. **Disable when not needed**: Set `FILE_IO_BENCHMARK_ENABLED=false` to avoid logging overhead
3. **Review logs regularly**: Check `storage/logs/file_io_benchmark.log` for performance bottlenecks

## Testing

Run the test script to verify functionality:

```bash
cd src
php tests/test_file_io_benchmark.php
```

Then check the log file:

```bash
tail -f storage/logs/file_io_benchmark.log
```

## Integration Examples

### Existing Code (No Changes Required)
```php
// Your existing code continues to work
Storage::disk('backend')->get('file.json');
file_get_contents('/path/to/file');
```

### Add Benchmarking (Gradual Migration)
```php
// Wrap critical file operations with benchmark logging
Storage::benchmark(
    fn() => Storage::disk('backend')->get('critical-config.json'),
    'storage_get',
    'critical-config.json',
    ['disk' => 'backend', 'critical' => true]
);

// Or use helper functions
$config = benchmark_file_get_contents('/path/to/critical-config.json');
```
