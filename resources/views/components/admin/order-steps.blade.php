@props([
    'steps',
    'deadlinePassed' => false,
    'canFinish' => false,
    'finishAction' => null,
])

<section {{ $attributes->class(['mb-4 border border-slate-200 bg-white']) }}>
    <div class="border-b border-slate-200 px-4 py-3">
        <h2 class="text-sm font-semibold">Alur pesanan</h2>
        <p class="mt-1 text-sm text-slate-500">Langkah yang sudah selesai, yang sedang berjalan, dan yang belum.</p>
    </div>

    <ol class="divide-y divide-slate-200 xl:grid xl:grid-cols-5 xl:divide-x xl:divide-y-0">
        @foreach ($steps as $index => $step)
            <li
                class="flex gap-3 p-4"
                @if ($step['state'] === 'current') aria-current="step" @endif
            >
                <span @class([
                    'inline-flex size-7 shrink-0 items-center justify-center text-xs font-semibold',
                    'bg-teal-700 text-white' => $step['state'] === 'done',
                    'bg-amber-500 text-amber-950' => $step['state'] === 'current',
                    'bg-slate-100 text-slate-500' => $step['state'] === 'upcoming',
                ])>
                    @if ($step['state'] === 'done')
                        <x-icon name="lucide:check" width="0.9rem" height="0.9rem" />
                    @else
                        {{ $index + 1 }}
                    @endif
                </span>
                <div class="min-w-0">
                    <p @class([
                        'text-sm font-semibold',
                        'text-teal-800' => $step['state'] === 'done',
                        'text-amber-900' => $step['state'] === 'current',
                        'text-slate-500' => $step['state'] === 'upcoming',
                    ])>{{ $step['label'] }}</p>
                    <p @class([
                        'mt-0.5 text-xs',
                        'text-teal-700' => $step['state'] === 'done',
                        'text-amber-800' => $step['state'] === 'current',
                        'text-slate-400' => $step['state'] === 'upcoming',
                    ])>
                        {{ match ($step['state']) {
                            'done' => 'Selesai',
                            'current' => 'Sedang berjalan',
                            default => 'Belum',
                        } }}
                    </p>
                    @if ($canFinish && $step['key'] === 'fulfillment' && filled($finishAction))
                        <form
                            method="POST"
                            action="{{ $finishAction }}"
                            class="mt-3"
                            data-confirm
                            data-confirm-icon="question"
                            data-confirm-title="Tandai pesanan ini selesai?"
                            data-confirm-text="Pesanan akan ditandai selesai setelah produk diterima pembeli."
                            data-confirm-button="Ya, tandai selesai"
                            data-confirm-cancel="Batal"
                        >
                            @csrf
                            <x-admin.button type="submit" icon="lucide:check" class="shadow-lg shadow-lime-400/50">
                                Tandai selesai
                            </x-admin.button>
                        </form>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>

    @if ($deadlinePassed)
        <p class="border-t border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-900">Batas bayar pesanan ini sudah lewat.</p>
    @endif
</section>
