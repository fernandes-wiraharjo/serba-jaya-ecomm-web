@extends('layouts.admin-app')

@section('title', 'Import from GF')
@section('heading', 'Import from GF')

@section('heading-icon')
    <x-icon name="lucide:file-up" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="admin-toolbar">
        <p>
            @if ($productCount === 1)
                1 product from GF.
            @else
                {{ $productCount }} products from GF.
            @endif
            GF is the source of truth for stock. Importing an XML or Excel export updates matching products and replaces their units, prices, and promotions. Products that are not in the file stay as they are.
        </p>
    </div>

    @unless ($catalogReady)
        <x-admin.alert type="warning">Run the pending GF migration before importing.</x-admin.alert>
    @endunless

    <div class="admin-panel admin-form">
        <div class="admin-panel-body">
            <form
                method="POST"
                action="{{ route('admin.gf.import.store') }}"
                enctype="multipart/form-data"
                data-confirm
                data-confirm-icon="warning"
                data-confirm-title="Import this GF file?"
                data-confirm-text="Matching products are updated from the file, including stock."
                data-confirm-button="Import"
                data-confirm-cancel="Cancel"
            >
                @csrf

                <div class="admin-field">
                    <label for="file">GF export</label>
                    <input
                        id="file"
                        type="file"
                        name="file"
                        accept=".xml,.xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/xml"
                        required
                    >
                    @error('file')
                        <p class="admin-field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="admin-form-actions">
                    <x-admin.button type="submit" icon="lucide:file-up">
                        Import from GF
                    </x-admin.button>
                </div>
            </form>
        </div>
    </div>

    @if ($imports !== null)
        <div class="admin-panel admin-section">
            <h2 class="admin-subsection-title">Import log</h2>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Imported by</th>
                            <th>When</th>
                            <th>File</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($imports as $import)
                            <tr>
                                <td>{{ $import->admin_name }}</td>
                                <td>{{ $import->created_at?->format('M j, Y g:i A') }}</td>
                                <td>{{ $import->filename }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="admin-table-empty">No imports yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($imports->hasPages())
                <div class="admin-pagination">
                    {{ $imports->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection
