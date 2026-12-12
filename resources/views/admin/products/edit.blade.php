@extends('layouts.admin-app')

@section('title', 'Edit product')
@section('heading', 'Edit product')

@section('heading-icon')
    <x-icon name="lucide:package" width="1.05rem" height="1.05rem" />
@endsection

@php
    $control = 'w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20';
    $label = 'mb-1 block text-[0.8125rem] font-medium';
@endphp

@section('content')
    <a href="{{ route('admin.products.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Back to products</span>
    </a>

    <div class="max-w-3xl border border-slate-200 bg-white">
        <div class="p-4">
            <dl class="mb-4 grid grid-cols-[repeat(auto-fit,minmax(8rem,1fr))] gap-x-4 gap-y-2.5 border border-slate-200 bg-slate-50 p-3 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Code</dt>
                    <dd class="mt-0.5 font-mono font-semibold">{{ $product->code }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Name</dt>
                    <dd class="mt-0.5 font-semibold">{{ $product->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">GF group</dt>
                    <dd class="mt-0.5 font-semibold">{{ $product->group_name !== '' ? $product->group_name : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Stock</dt>
                    <dd class="mt-0.5 font-semibold">{{ \Illuminate\Support\Number::format($product->stock, locale: 'id') }} {{ $product->base_unit }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Status</dt>
                    <dd class="mt-0.5 font-semibold">
                        @if ($product->status === 'Aktif')
                            <span class="inline-flex items-center gap-1.5 bg-emerald-100 px-1.5 py-0.5 text-xs font-semibold text-emerald-700">
                                <span class="size-1.5 rounded-full bg-current"></span>
                                Aktif
                            </span>
                        @elseif (filled($product->status))
                            <span class="inline-flex items-center gap-1.5 bg-red-50 px-1.5 py-0.5 text-xs font-semibold text-red-700">
                                <span class="size-1.5 rounded-full bg-current"></span>
                                {{ $product->status }}
                            </span>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div class="col-span-full">
                    <dt class="text-xs text-slate-500">GF sell prices</dt>
                    <dd class="mt-0.5 flex flex-wrap gap-x-3 gap-y-1 font-medium">
                        @forelse ($product->salePrices as $price)
                            <span>Level {{ $price->level }}: {{ $rupiah($price->amount) }} {{ $price->unit }}</span>
                        @empty
                            —
                        @endforelse
                    </dd>
                </div>
            </dl>

            @unless ($shopReady)
                <x-admin.alert type="warning">Run the pending product shop migration before editing shop details.</x-admin.alert>
            @else
                <p class="mb-3 text-[0.8125rem] text-slate-500">Stock, name, and GF sell prices stay as imported. These fields are the shop content GF does not export.</p>

                <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="image" class="{{ $label }}">Image</label>
                        <div class="relative mb-2 aspect-square w-40 overflow-hidden border border-slate-200 bg-slate-100">
                            <img
                                src="{{ $product->detail?->image_url ?? asset('images/product-placeholder.svg') }}"
                                alt=""
                                class="absolute inset-0 size-full object-contain"
                            >
                        </div>
                        <input id="image" class="{{ $control }}" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                        @error('image')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                        @if ($product->detail?->image_path)
                            <label class="mt-2 flex items-center gap-1.5 text-[0.8125rem]">
                                <input type="checkbox" name="remove_image" value="1" class="size-auto" @checked(old('remove_image'))>
                                <span>Remove current image</span>
                            </label>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="description" class="{{ $label }}">Description</label>
                        <textarea id="description" name="description" rows="5" class="{{ $control }}">{{ old('description', $product->detail?->description) }}</textarea>
                        @error('description')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-x-3 sm:grid-cols-3">
                        <div class="mb-3">
                            <label for="category" class="{{ $label }}">Category <span class="font-normal text-slate-500">(Kategori)</span></label>
                            <input id="category" class="{{ $control }}" type="text" name="category" value="{{ old('category', $product->detail?->category) }}" maxlength="100">
                            @error('category')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="kind" class="{{ $label }}">Type <span class="font-normal text-slate-500">(Jenis)</span></label>
                            <input id="kind" class="{{ $control }}" type="text" name="kind" value="{{ old('kind', $product->detail?->kind) }}" maxlength="100">
                            @error('kind')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="weight" class="{{ $label }}">Weight <span class="font-normal text-slate-500">(Berat)</span></label>
                            <input id="weight" class="{{ $control }}" type="text" name="weight" value="{{ old('weight', $product->detail?->weight) }}" maxlength="50" placeholder="5 kg">
                            @error('weight')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-x-3 sm:grid-cols-2">
                        <div class="mb-3">
                            <label for="member_price" class="{{ $label }}">Member price <span class="font-normal text-slate-500">(rupiah, no separators)</span></label>
                            <input id="member_price" class="{{ $control }}" type="number" name="member_price" min="0" step="1" value="{{ old('member_price', $product->detail?->member_price) }}">
                            @error('member_price')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="reward_points" class="{{ $label }}">Points per unit</label>
                            <input id="reward_points" class="{{ $control }}" type="number" name="reward_points" min="0" step="1" value="{{ old('reward_points', $product->detail?->reward_points ?? 0) }}">
                            @error('reward_points')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <fieldset class="mt-1 border-0 p-0">
                        <legend class="mb-1 text-[0.8125rem] font-semibold">Quantity prices</legend>
                        <p class="mb-3 text-[0.8125rem] text-slate-500">Volume breaks for the same unit, such as 1–4 and 5–9. Leave the maximum blank for that quantity and above. Leave a row empty to skip it. These are separate from the GF unit levels above.</p>
                        <div class="mb-1 grid grid-cols-[1fr_1fr_1.4fr] gap-2 text-xs text-slate-500">
                            <span>Min</span>
                            <span>Max</span>
                            <span>Price (rupiah)</span>
                        </div>
                        @php
                            $savedTiers = $product->quantityPrices->map(fn ($price) => [
                                'min_quantity' => $price->min_quantity,
                                'max_quantity' => $price->max_quantity,
                                'amount' => $price->amount,
                            ])->all();
                            $tierRows = array_pad(array_slice(old('quantity_prices', $savedTiers), 0, 5), 5, [
                                'min_quantity' => '',
                                'max_quantity' => '',
                                'amount' => '',
                            ]);
                        @endphp
                        @foreach ($tierRows as $index => $tier)
                            <div class="mb-2 grid grid-cols-[1fr_1fr_1.4fr] gap-2">
                                <div>
                                    <input class="{{ $control }}" type="number" name="quantity_prices[{{ $index }}][min_quantity]" min="1" step="1" value="{{ $tier['min_quantity'] ?? '' }}" aria-label="Minimum quantity {{ $index + 1 }}">
                                    @error('quantity_prices.'.$index.'.min_quantity')
                                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <input class="{{ $control }}" type="number" name="quantity_prices[{{ $index }}][max_quantity]" min="1" step="1" value="{{ $tier['max_quantity'] ?? '' }}" aria-label="Maximum quantity {{ $index + 1 }}">
                                    @error('quantity_prices.'.$index.'.max_quantity')
                                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <input class="{{ $control }}" type="number" name="quantity_prices[{{ $index }}][amount]" min="0" step="1" value="{{ $tier['amount'] ?? '' }}" aria-label="Price {{ $index + 1 }}">
                                    @error('quantity_prices.'.$index.'.amount')
                                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        @endforeach
                    </fieldset>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <x-admin.button type="submit" icon="lucide:check">
                            Save changes
                        </x-admin.button>
                        <a href="{{ route('admin.products.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Cancel</a>
                    </div>
                </form>
            @endunless
        </div>
    </div>
@endsection
