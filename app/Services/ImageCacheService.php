<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class ImageCacheService
{
    protected string $cachePath = 'cached-product-images';

    /**
     * Get cached image path or download and cache it
     */
    public function getCachedImageUrl(string $externalUrl): ?string
    {
        if (!$externalUrl) {
            return null;
        }

        // Generate hash from URL for cache key
        $hash = hash('sha256', $externalUrl);
        $extension = $this->getExtensionFromUrl($externalUrl);
        $filename = $hash . '.' . $extension;
        $path = $this->cachePath . '/' . $filename;

        // Check if already cached
        if (Storage::disk('public')->exists($path)) {
            return Storage::url($path);
        }

        // Download and cache
        try {
            $response = Http::timeout(10)->get($externalUrl);

            if ($response->successful() && $response->body()) {
                Storage::disk('public')->put($path, $response->body());
                return Storage::url($path);
            }

            Log::warning("Failed to cache image from {$externalUrl}: " . $response->status());
        } catch (\Exception $e) {
            Log::error("Error caching image from {$externalUrl}: " . $e->getMessage());
        }

        // Return original URL as fallback
        return $externalUrl;
    }

    /**
     * Get cached image URL for a Product through StoreProduct
     */
    public function getCachedProductImageUrl(string $storeProductId): ?string
    {
        $storeProduct = \App\Models\StoreProduct::with('product')->find($storeProductId);

        if (!$storeProduct || !$storeProduct->product) {
            return null;
        }

        $product = $storeProduct->product;

        if (!$product->image_url) {
            return null;
        }

        // Try to get cached thumbnail first
        $thumbnailUrl = $product->thumbnail_url;

        if (!$thumbnailUrl) {
            return null;
        }

        return $this->getCachedImageUrl($thumbnailUrl);
    }

    /**
     * Pre-cache images for multiple products
     */
    public function cacheImagesForProducts(array $productIds): void
    {
        foreach ($productIds as $productId) {
            $this->getCachedProductImageUrl($productId);
        }
    }

    /**
     * Extract file extension from URL
     */
    protected function getExtensionFromUrl(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $extension = pathinfo($path, PATHINFO_EXTENSION);

        // Default to jpg if no extension found
        return $extension ?: 'jpg';
    }

    /**
     * Clear all cached images
     */
    public function clearCache(): void
    {
        if (Storage::disk('public')->exists($this->cachePath)) {
            Storage::disk('public')->deleteDirectory($this->cachePath);
        }
    }

    /**
     * Get cache statistics
     */
    public function getCacheStats(): array
    {
        if (!Storage::disk('public')->exists($this->cachePath)) {
            return ['count' => 0, 'size' => 0];
        }

        $files = Storage::disk('public')->allFiles($this->cachePath);
        $size = 0;

        foreach ($files as $file) {
            $size += Storage::disk('public')->size($file);
        }

        return [
            'count' => count($files),
            'size' => $size,
            'size_human' => $this->formatBytes($size),
        ];
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }
}