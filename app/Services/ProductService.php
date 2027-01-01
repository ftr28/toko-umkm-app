<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMutation;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductService
{
    public function createProduct(
        array $data,
        Store $store,
        User $user,
        ?UploadedFile $imageFile = null
    ): Product {
        $uploadedPath = null;

        try {
            return DB::transaction(function () use (
                $data,
                $store,
                $user,
                $imageFile,
                &$uploadedPath
            ) {
                $data['store_id'] = $store->id;
                $data['has_variants'] = false;
                $data['sold_count'] = 0;
                $data['rating_avg'] = 0;

                $product = Product::create($data);

                if ($product->stock > 0) {
                    StockMutation::create([
                        'product_id' => $product->id,
                        'variant_id' => null,
                        'type' => 'in',
                        'quantity' => $product->stock,
                        'stock_before' => 0,
                        'stock_after' => $product->stock,
                        'reference_type' => 'initial_stock',
                        'reference_id' => $product->id,
                        'notes' => 'Stok awal saat menambahkan produk.',
                        'created_by' => $user->id,
                        'created_at' => now(),
                    ]);
                }

                if ($imageFile) {
                    $uploadedPath = $imageFile->store('products', 'public');

                    if (!$uploadedPath) {
                        throw new \RuntimeException('Gagal menyimpan gambar produk.');
                    }

                    $product->images()->create([
                        'image_path' => $uploadedPath,
                        'is_primary' => true,
                    ]);
                }

                return $product;
            });
        } catch (\Throwable $e) {
            if ($uploadedPath) {
                Storage::disk('public')->delete($uploadedPath);
            }

            throw $e;
        }
    }

    public function updateProduct(
        Product $product,
        array $data,
        ?UploadedFile $imageFile = null
    ): Product {
        $newPath = null;
        $oldPath = null;

        try {
            $updatedProduct = DB::transaction(function () use (
                $product,
                $data,
                $imageFile,
                &$newPath,
                &$oldPath
            ) {
                $lockedProduct = Product::whereKey($product->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedProduct->update($data);

                if ($imageFile) {
                    $newPath = $imageFile->store('products', 'public');

                    if (!$newPath) {
                        throw new \RuntimeException('Gagal menyimpan gambar produk.');
                    }

                    $existingPrimary = $lockedProduct->primaryImage()->first();

                    if ($existingPrimary) {
                        $oldPath = $existingPrimary->image_path;
                        $existingPrimary->update([
                            'image_path' => $newPath,
                        ]);
                    } else {
                        $lockedProduct->images()->create([
                            'image_path' => $newPath,
                            'is_primary' => true,
                        ]);
                    }
                }

                return $lockedProduct;
            });
        } catch (\Throwable $e) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }

            throw $e;
        }

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return $updatedProduct;
    }

    public function adjustStock(
        Product $product,
        string $type,
        int $quantity,
        ?string $notes,
        User $user
    ): Product {
        return DB::transaction(function () use (
            $product,
            $type,
            $quantity,
            $notes,
            $user
        ) {
            $lockedProduct = Product::whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            $stockBefore = (int) $lockedProduct->stock;

            $stockAfter = match ($type) {
                'in' => $stockBefore + $quantity,
                'out' => $stockBefore - $quantity,
                'adjustment' => $quantity,
                default => throw ValidationException::withMessages([
                    'type' => 'Jenis penyesuaian stok tidak valid.',
                ]),
            };

            if ($stockAfter < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok tidak mencukupi. Stok saat ini adalah {$stockBefore}.",
                ]);
            }

            $mutationQty = $type === 'adjustment'
                ? abs($stockAfter - $stockBefore)
                : $quantity;

            $lockedProduct->update([
                'stock' => $stockAfter,
            ]);

            StockMutation::create([
                'product_id' => $lockedProduct->id,
                'variant_id' => null,
                'type' => $type,
                'quantity' => $mutationQty,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reference_type' => 'manual_adjustment',
                'reference_id' => $lockedProduct->id,
                'notes' => $notes ?: 'Penyesuaian stok oleh penjual.',
                'created_by' => $user->id,
                'created_at' => now(),
            ]);

            return $lockedProduct;
        });
    }
}
