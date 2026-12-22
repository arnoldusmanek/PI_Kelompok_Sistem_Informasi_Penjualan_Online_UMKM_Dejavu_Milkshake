<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $products = Product::with('category')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')->get();

        return view('panel.products.index', compact('products', 'q'));
    }

    public function create()
    {
        return view('panel.products.form', ['product' => new Product(['is_available' => true, 'stock' => 0]), 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Product::create($data);

        return redirect()->route('panel.products.index')->with('status', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('panel.products.form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        $product->update($data);

        return redirect()->route('panel.products.index')->with('status', 'Produk berhasil diperbarui.');
    }

    public function updateStock(Request $request, Product $product)
    {
        $data = $request->validate(['stock' => 'required|integer|min:0|max:100000']);
        $product->update($data);

        return back()->with('status', "Stok {$product->name} diperbarui.");
    }

    public function destroy(Product $product)
    {
        if ($product->orderItemsExist()) {
            $product->update(['is_available' => false]);

            return back()->with('status', 'Produk sudah pernah dipesan, jadi hanya dinonaktifkan (riwayat tetap aman).');
        }

        $this->deleteImage($product->image);
        $product->delete();

        return back()->with('status', 'Produk dihapus.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string|max:2000',
            'price' => 'required|numeric|min:0|max:100000000',
            'stock' => 'required|integer|min:0|max:100000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'is_available' => 'nullable|boolean',
        ], [
            'name.required' => 'Data produk tidak valid: nama wajib diisi.',
            'price.required' => 'Data produk tidak valid: harga wajib diisi.',
            'image.image' => 'File harus berupa gambar (jpg, png, atau webp).',
            'image.mimes' => 'Format gambar harus jpg, png, atau webp.',
            'image.max' => 'Ukuran gambar maksimal 8 MB.',
            'image.uploaded' => 'Gambar gagal diunggah. Ukurannya melebihi batas server, coba pilih foto yang lebih kecil.',
        ]);

        $data['is_available'] = $request->boolean('is_available');

        if ($request->hasFile('image')) {
            $this->deleteImage($product?->image);
            $data['image'] = $this->storeImage($request->file('image'));
        } else {
            unset($data['image']);
        }

        return $data;
    }

    /**
     * Simpan gambar langsung ke public/images/products supaya selalu bisa dibuka
     * tanpa perlu "php artisan storage:link". Foto dari HP diperkecil dan
     * diputar sesuai orientasinya agar ringan dan tidak miring.
     */
    private function storeImage(UploadedFile $file): string
    {
        $dir = public_path('images/products');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $base = 'produk-' . now()->format('YmdHis') . '-' . Str::lower(Str::random(6));

        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            try {
                $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
                if ($src !== false) {
                    $w = imagesx($src);
                    $h = imagesy($src);
                    $scale = min(1, 1200 / max($w, $h));
                    $nw = max(1, (int) round($w * $scale));
                    $nh = max(1, (int) round($h * $scale));

                    $dst = imagecreatetruecolor($nw, $nh);
                    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    imagedestroy($src);

                    if (function_exists('exif_read_data') && in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg'], true)) {
                        $exif = @exif_read_data($file->getRealPath());
                        $rotated = match ((int) ($exif['Orientation'] ?? 1)) {
                            3 => imagerotate($dst, 180, 0),
                            6 => imagerotate($dst, -90, 0),
                            8 => imagerotate($dst, 90, 0),
                            default => $dst,
                        };
                        if ($rotated !== false) {
                            $dst = $rotated;
                        }
                    }

                    if (imagejpeg($dst, "{$dir}/{$base}.jpg", 85)) {
                        imagedestroy($dst);

                        return "images/products/{$base}.jpg";
                    }
                    imagedestroy($dst);
                }
            } catch (\Throwable $e) {
                // jatuh ke penyimpanan apa adanya di bawah
            }
        }

        $name = $base . '.' . $file->extension();
        $file->move($dir, $name);

        return "images/products/{$name}";
    }

    /** Hapus hanya gambar hasil upload; gambar bawaan seeder tidak disentuh. */
    private function deleteImage(?string $path): void
    {
        if (! $path) {
            return;
        }
        if (str_starts_with($path, 'images/products/produk-')) {
            $full = public_path($path);
            if (is_file($full)) {
                @unlink($full);
            }
        } elseif (! str_starts_with($path, 'images/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
