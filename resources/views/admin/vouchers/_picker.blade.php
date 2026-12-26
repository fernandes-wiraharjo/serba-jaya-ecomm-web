<div class="mt-3 grid gap-3 lg:grid-cols-2">
    <div class="border border-slate-200">
        <div class="border-b border-slate-200 p-2">
            <input
                type="search"
                class="h-[2.125rem] w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20"
                placeholder="Cari"
                x-model="query"
            >
        </div>
        <ul class="max-h-72 overflow-y-auto">
            <template x-for="item in available()" :key="item.id">
                <li>
                    <button
                        type="button"
                        class="flex w-full items-start justify-between gap-2 border-b border-slate-100 px-3 py-2 text-left text-[0.8125rem] hover:bg-slate-50"
                        @click="add(item.id)"
                    >
                        <span x-text="label(item)"></span>
                        <span class="shrink-0 text-teal-700">Pilih</span>
                    </button>
                </li>
            </template>
            <li class="px-3 py-4 text-center text-sm text-slate-500" x-show="available().length === 0" x-text="emptyAvailable"></li>
        </ul>
    </div>

    <div class="border border-slate-200">
        <div class="border-b border-slate-200 bg-slate-50 px-3 py-2 text-[0.8125rem] font-medium text-slate-500">Dipilih</div>
        <ul class="max-h-72 overflow-y-auto">
            <template x-for="item in selected()" :key="'selected-' + item.id">
                <li>
                    <input type="hidden" :name="inputName" :value="item.id">
                    <button
                        type="button"
                        class="flex w-full items-start justify-between gap-2 border-b border-slate-100 px-3 py-2 text-left text-[0.8125rem] hover:bg-slate-50"
                        @click="remove(item.id)"
                    >
                        <span x-text="label(item)"></span>
                        <span class="shrink-0 text-red-700">Hapus</span>
                    </button>
                </li>
            </template>
            <li class="px-3 py-4 text-center text-sm text-slate-500" x-show="selected().length === 0" x-text="emptySelected"></li>
        </ul>
    </div>
</div>
