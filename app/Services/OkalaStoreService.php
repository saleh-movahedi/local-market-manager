<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OkalaStoreService
{
    protected string $baseUrl = 'https://apigateway.okala.com';

    /**
     * استخراج نام فروشگاه از URL اوکالا
     */
    public function extractStoreInfo(string $storeUrl): ?array
    {
        // استخراج کد فروشگاه از URL
        // https://www.okala.com/store/51628
        // https://www.okala.com/store/6739
        $storeCode = $this->extractStoreCode($storeUrl);

        if (!$storeCode) {
            return null;
        }

        // دریافت اطلاعات فروشگاه از API
        $storeInfo = $this->fetchStoreInfo($storeCode);

        if (!$storeInfo) {
            return null;
        }

        return [
            'code' => $storeCode,
            'name' => $storeInfo['name'] ?? null,
            'url' => "https://www.okala.com/store/{$storeCode}",
            'type' => 'okala',
        ];
    }

    /**
     * استخراج کد فروشگاه از URL
     */
    protected function extractStoreCode(string $url): ?string
    {
        if (preg_match('#okala\.com/store/(\d+)#', $url, $matches)) {
            return $matches[1];
        }

        if (preg_match('#/store/(\d+)#', $url, $matches)) {
            return $matches[1];
        }

        if (is_numeric($storeCode)) {
            return $storeCode;
        }

        return null;
    }

    /**
     * دریافت اطلاعات فروشگاه از API
     */
    protected function fetchStoreInfo(string $storeCode): ?array
    {
        // تلاش 1: دریافت از API فروشگاه (opex/v2/stores/details)
        // این API با StoreId کار می‌کند، نه code
        // برای StoreId 51628، API این آدرس را برمی‌گرداند:
        // https://apigateway.okala.com/api/opex/v2/stores/details?Latitude=35.747263&longitude=51.784092&StoreId=51628&customerSegments=null&IncludeAlternativeBranches=true

        try {
            // latitude و longitude پیش‌فرض تهران (می‌توان از دیتابیس هم خواند)
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'application/json',
                'Accept-Language' => 'fa-IR,fa;q=0.9,en;q=0.8',
                'Referer' => 'https://www.okala.com/',
            ])->timeout(15)->get("{$this->baseUrl}/api/opex/v2/stores/details", [
                'Latitude' => '35.747263',
                'longitude' => '51.784092',
                'StoreId' => $storeCode,
                'customerSegments' => 'null',
                'IncludeAlternativeBranches' => 'true',
            ]);

            Log::info("Fetching store info from opex API", [
                'storeCode' => $storeCode,
                'status' => $response->status(),
                'url' => $response->effectiveUrl ?? '',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['success']) && $data['success'] && isset($data['data'])) {
                    $storeData = $data['data'];
                    Log::info("Store info fetched from opex API", ['name' => $storeData['storeName'] ?? 'unknown']);
                    return [
                        'name' => $storeData['storeName'] ?? null,
                        'code' => $storeCode,
                        'slug' => null,
                        'type' => $storeData['storeType'] ?? null,
                        'logo' => $storeData['logo'] ?? null,
                    ];
                }
                Log::warning("Opex API returned unexpected structure", ['data' => $data]);
            } else {
                Log::warning("Opex API failed", ['status' => $response->status(), 'body' => $response->body()]);
            }
        } catch (\Exception $e) {
            Log::error("Failed to fetch store info from opex API: {$e->getMessage()}", ['storeCode' => $storeCode]);
        }

        // تلاش 2: API v2 catalog store
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'application/json',
                'Accept-Language' => 'fa-IR,fa;q=0.9,en;q=0.8',
                'Referer' => 'https://www.okala.com/',
            ])->timeout(15)->get("{$this->baseUrl}/api/unicorn/v2/catalog/store/{$storeCode}");

            Log::info("Fetching store info from catalog API v2", [
                'storeCode' => $storeCode,
                'status' => $response->status(),
                'url' => $response->effectiveUrl ?? '',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['data'])) {
                    Log::info("Store info fetched from catalog API v2", ['name' => $data['data']['name'] ?? 'unknown']);
                    return [
                        'name' => $data['data']['name'] ?? null,
                        'code' => $data['data']['code'] ?? null,
                        'slug' => $data['data']['slug'] ?? null,
                    ];
                }
                Log::warning("Catalog API v2 returned unexpected structure", ['data' => $data]);
            } else {
                Log::warning("Catalog API v2 failed", ['status' => $response->status(), 'body' => $response->body()]);
            }
        } catch (\Exception $e) {
            Log::error("Failed to fetch store info from catalog API v2: {$e->getMessage()}", ['storeCode' => $storeCode]);
        }

        // تلاش 2: دریافت از API v1 catalog store
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'application/json',
                'Accept-Language' => 'fa-IR,fa;q=0.9,en;q=0.8',
                'Referer' => 'https://www.okala.com/',
            ])->timeout(15)->get("{$this->baseUrl}/api/unicorn/v1/catalog/store/{$storeCode}");

            Log::info("Fetching store info from catalog API v1", [
                'storeCode' => $storeCode,
                'status' => $response->status(),
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['data'])) {
                    Log::info("Store info fetched from catalog API v1", ['name' => $data['data']['name'] ?? 'unknown']);
                    return [
                        'name' => $data['data']['name'] ?? null,
                        'code' => $data['data']['code'] ?? null,
                        'slug' => $data['data']['slug'] ?? null,
                    ];
                }
                Log::warning("Catalog API v1 returned unexpected structure", ['data' => $data]);
            } else {
                Log::warning("Catalog API v1 failed", ['status' => $response->status(), 'body' => $response->body()]);
            }
        } catch (\Exception $e) {
            Log::error("Failed to fetch store info from catalog API v1: {$e->getMessage()}", ['storeCode' => $storeCode]);
        }

        // تلاش 3: دریافت از API برند
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'application/json',
                'Referer' => 'https://www.okala.com/',
            ])->timeout(15)->get("{$this->baseUrl}/api/azarakhsh/v1/Brand/brand-specific-page/{$storeCode}");

            Log::info("Fetching store info from brand API", [
                'storeCode' => $storeCode,
                'status' => $response->status(),
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['Value']['name'])) {
                    return [
                        'name' => $data['Value']['name'],
                        'code' => $storeCode,
                    ];
                }
                Log::warning("Brand API returned unexpected structure", ['data' => $data]);
            } else {
                Log::warning("Brand API failed", ['status' => $response->status(), 'body' => $response->body()]);
            }
        } catch (\Exception $e) {
            Log::error("Failed to fetch store info from brand API: {$e->getMessage()}", ['storeCode' => $storeCode]);
        }

        return null;
    }

    /**
     * ایجاد/بروزرسانی فروشگاه مرجع از URL
     */
    public function createOrUpdateFromUrl(string $storeUrl): ?\App\Models\ReferenceStore
    {
        $storeInfo = $this->extractStoreInfo($storeUrl);

        if (!$storeInfo || !$storeInfo['name']) {
            return null;
        }

        return \App\Models\ReferenceStore::updateOrCreate(
            ['code' => $storeInfo['code']],
            [
                'name' => $storeInfo['name'],
                'url' => $storeInfo['url'],
                'type' => 'okala',
                'is_active' => true,
            ]
        );
    }
}