<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportGfCatalogRequest;
use App\Models\Admin;
use App\Models\GfImport;
use App\Models\GfProduct;
use App\Support\GfCatalogImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use InvalidArgumentException;

class GfImportController extends Controller
{
    /**
     * Show the GF import form.
     */
    public function create(): View
    {
        $this->authorize('viewAny', GfProduct::class);

        $catalogReady = $this->catalogReady();

        return view('admin.gf.import', [
            'catalogReady' => $catalogReady,
            'productCount' => Schema::hasTable('gf_products') ? GfProduct::query()->count() : 0,
            'imports' => Schema::hasTable('gf_imports')
                ? GfImport::query()->latest()->paginate(10)
                : null,
        ]);
    }

    /**
     * Import a GF product export and update matching products.
     */
    public function store(ImportGfCatalogRequest $request, GfCatalogImporter $importer): RedirectResponse
    {
        if (! $this->catalogReady()) {
            return back()->with('error', 'Jalankan migrasi GF yang tertunda sebelum mengimpor.');
        }

        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            return back()->with('error', 'Berkas ini bukan ekspor produk GF.');
        }

        $admin = $request->user('admin');

        if (! $admin instanceof Admin) {
            abort(403);
        }

        try {
            $result = $importer->import($file, $admin);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with(
            'success',
            "Impor GF selesai. Dibuat {$result->created}, diperbarui {$result->updated}.",
        );
    }

    /**
     * Determine whether the GF catalog and import log tables exist.
     */
    private function catalogReady(): bool
    {
        return Schema::hasTable('gf_products') && Schema::hasTable('gf_imports');
    }
}
