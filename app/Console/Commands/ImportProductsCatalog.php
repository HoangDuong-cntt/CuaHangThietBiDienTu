<?php

namespace App\Console\Commands;

use App\Services\Catalog\JsonLdProductScraper;
use App\Services\Catalog\ProductImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

class ImportProductsCatalog extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'catalog:import
        {--source=file : Nguồn dữ liệu: file (JSON/CSV) hoặc url (JSON-LD/OpenGraph công khai)}
        {--path= : Đường dẫn file JSON/CSV (với source=file) hoặc file danh sách URL (với source=url)}
        {--url=* : Một hoặc nhiều URL sản phẩm công khai (chỉ dùng với source=url)}
        {--category= : Slug hoặc ID danh mục mặc định nếu dữ liệu nguồn chưa có}
        {--delay-ms=1000 : Độ trễ giữa mỗi request URL (ms) để tránh quá tải nguồn}
        {--dry-run : Xem trước kết quả mà không ghi vào database}
        {--update-existing : Cập nhật sản phẩm đã tồn tại (khớp theo slug hoặc sku_master)}
        {--download-images : Tải ảnh sản phẩm về storage/app/public/products}
        {--no-create-brands : Không tự tạo hãng mới nếu chưa có trong bảng brands}
        {--export-json= : Lưu dữ liệu đã chuẩn hóa ra file JSON để kiểm duyệt trước khi nạp}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Nhập hoặc cào thông tin thiết bị công nghệ (JSON/CSV hoặc URL JSON-LD công khai) vào catalog.';

    /**
     * Execute the console command.
     */
    public function handle(ProductImportService $importService, JsonLdProductScraper $scraper): int
    {
        $source = strtolower((string) $this->option('source'));
        if (! in_array($source, ['file', 'url'], true)) {
            $this->error("Giá trị --source không hợp lệ: {$source}. Chỉ hỗ trợ 'file' hoặc 'url'.");

            return self::INVALID;
        }

        $defaultCategory = $this->option('category') ? (string) $this->option('category') : null;
        $dryRun = (bool) $this->option('dry-run');
        $updateExisting = (bool) $this->option('update-existing');
        $downloadImages = (bool) $this->option('download-images');
        $createBrands = ! (bool) $this->option('no-create-brands');
        $exportJsonPath = $this->option('export-json') ? (string) $this->option('export-json') : null;

        try {
            $payloads = $source === 'file'
                ? $this->loadFromFile((string) $this->option('path'))
                : $this->loadFromUrls($scraper, $defaultCategory);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($exportJsonPath !== null && $payloads !== []) {
            File::ensureDirectoryExists(dirname($exportJsonPath));
            File::put(
                $exportJsonPath,
                json_encode($payloads, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL,
            );
            $this->info("Đã xuất dữ liệu chuẩn hóa ra: {$exportJsonPath}");
        }

        if ($payloads === []) {
            $this->warn('Không có bản ghi sản phẩm nào để xử lý.');

            return self::SUCCESS;
        }

        $stats = [
            'created' => 0,
            'updated' => 0,
            'would_create' => 0,
            'would_update' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        $rows = [];

        foreach ($payloads as $index => $payload) {
            try {
                $result = $importService->import($payload, [
                    'default_category_slug' => $defaultCategory,
                    'dry_run' => $dryRun,
                    'update_existing' => $updateExisting,
                    'create_brands' => $createBrands,
                    'download_images' => $downloadImages,
                ]);

                $stats[$result['action']]++;
                $rows[] = [
                    $index + 1,
                    $result['action'],
                    $result['slug'],
                    $result['sku_master'],
                    $result['message'],
                ];
            } catch (Throwable $exception) {
                $stats['failed']++;
                $rows[] = [
                    $index + 1,
                    'failed',
                    (string) ($payload['slug'] ?? '-'),
                    (string) ($payload['sku_master'] ?? '-'),
                    $exception->getMessage(),
                ];
            }
        }

        $this->table(['#', 'Hành động', 'Slug', 'SKU', 'Chi tiết'], $rows);
        $this->info(sprintf(
            'Hoàn tất (%s): thêm mới=%d, cập nhật=%d, dự kiến thêm=%d, dự kiến cập nhật=%d, bỏ qua=%d, lỗi=%d.',
            $dryRun ? 'dry-run' : 'thực thi',
            $stats['created'],
            $stats['updated'],
            $stats['would_create'],
            $stats['would_update'],
            $stats['skipped'],
            $stats['failed'],
        ));

        return $stats['failed'] > 0 && ($stats['created'] + $stats['updated'] + $stats['would_create'] + $stats['would_update'] + $stats['skipped']) === 0
            ? self::FAILURE
            : self::SUCCESS;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadFromFile(string $path): array
    {
        if ($path === '') {
            throw new \InvalidArgumentException('Vui lòng truyền --path=<duong-dan-file.json|csv>.');
        }

        if (! File::exists($path)) {
            throw new \RuntimeException("Không tìm thấy file: {$path}");
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($extension === 'json') {
            $decoded = json_decode((string) File::get($path), true);
            if (! is_array($decoded)) {
                throw new \RuntimeException("File JSON không hợp lệ: {$path}");
            }

            if (! array_is_list($decoded)) {
                $decoded = [$decoded];
            }

            return array_values(array_filter($decoded, 'is_array'));
        }

        if ($extension === 'csv') {
            return $this->parseCsv($path);
        }

        throw new \RuntimeException("Định dạng file không hỗ trợ: .{$extension}. Chỉ hỗ trợ .json hoặc .csv.");
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new \RuntimeException("Không thể mở file CSV: {$path}");
        }

        $headers = fgetcsv($handle);
        if (! is_array($headers) || $headers === []) {
            fclose($handle);

            return [];
        }

        $headers = array_map(static fn ($h): string => trim((string) $h), $headers);
        $records = [];

        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || $row === []) {
                continue;
            }

            $item = [];
            foreach ($headers as $idx => $header) {
                if ($header === '') {
                    continue;
                }
                $item[$header] = isset($row[$idx]) ? trim((string) $row[$idx]) : null;
            }

            if (isset($item['images']) && is_string($item['images']) && $item['images'] !== '') {
                $item['images'] = array_values(array_filter(array_map('trim', explode('|', $item['images']))));
            }

            $records[] = $item;
        }

        fclose($handle);

        return $records;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadFromUrls(JsonLdProductScraper $scraper, ?string $defaultCategory): array
    {
        /** @var list<string> $urls */
        $urls = array_values(array_filter(array_map('trim', (array) $this->option('url'))));
        $path = (string) $this->option('path');

        if ($path !== '') {
            if (! File::exists($path)) {
                throw new \RuntimeException("Không tìm thấy file danh sách URL: {$path}");
            }

            $lines = preg_split('/\R/', (string) File::get($path)) ?: [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed !== '' && ! str_starts_with($trimmed, '#')) {
                    $urls[] = $trimmed;
                }
            }
        }

        $urls = array_values(array_unique($urls));
        if ($urls === []) {
            throw new \InvalidArgumentException('Vui lòng truyền ít nhất một --url=... hoặc --path=<file-url.txt>.');
        }

        $delayMs = max(0, (int) $this->option('delay-ms'));
        $payloads = [];

        foreach ($urls as $idx => $url) {
            if ($idx > 0 && $delayMs > 0) {
                usleep($delayMs * 1000);
            }

            try {
                $this->line("Đang đọc: {$url}");
                $payloads[] = $scraper->scrape($url, $defaultCategory);
            } catch (Throwable $exception) {
                $this->warn("Bỏ qua {$url}: {$exception->getMessage()}");
            }
        }

        return $payloads;
    }
}
