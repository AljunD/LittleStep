@extends('components.app')

@section('title', 'Create Evaluation - ' . $domainName)

@section('content')
@php
    $ordinals = [1 => '1st', 2 => '2nd', 3 => '3rd'];
@endphp
<div class="max-w-7xl mx-auto my-10 px-4 xl:px-0">

    <x-validation-errors />

    <div class="text-center mb-6">
        <h1 class="text-3xl font-black text-gray-900 uppercase tracking-tighter">{{ $domainName }} Domain</h1>
        <p class="text-xs text-gray-500 mt-2 uppercase tracking-widest font-semibold">
            Early Childhood Care and Development (ECCD) Checklist
        </p>
        @if($child)
            <p class="text-sm text-gray-600 mt-3">
                Evaluating: <span class="font-bold">{{ $child->first_name }} {{ $child->last_name }}</span>
            </p>
        @endif

        <div class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-blue-50 text-blue-700 rounded-full text-sm font-semibold">
            You are filling:
            <span class="bg-blue-600 text-white px-2 py-0.5 rounded">
                {{ $currentRound }}{{ $currentRound == 1 ? 'st' : ($currentRound == 2 ? 'nd' : 'rd') }} Evaluation
            </span>
        </div>
    </div>

    <div class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-800">
        <strong>Reminder:</strong>
        @if($maxAllowedRound === 1)
            The <strong>2nd and 3rd Evaluation</strong> columns are disabled until you complete the 
            <strong>1st Evaluation of all 7 domains</strong>.
        @elseif($maxAllowedRound === 2)
            The <strong>3rd Evaluation</strong> column is disabled until you complete the 
            <strong>2nd Evaluation of all 7 domains</strong>.
        @else
            All three evaluations are now available.
        @endif
    </div>

    <form action="{{ route('progress.store') }}" method="POST" id="evaluation-form">
        @csrf
        <input type="hidden" name="child_id" value="{{ $child?->id }}">
        <input type="hidden" name="domain" value="{{ $domainKey }}">

        <div class="mb-6 max-w-sm">
            <label for="assessment_date" class="block text-sm font-bold text-gray-700 mb-1">
                Assessment date ({{ $currentRound }}{{ $currentRound === 1 ? 'st' : ($currentRound === 2 ? 'nd' : 'rd') }} evaluation)
            </label>
            <input
                type="date"
                id="assessment_date"
                name="assessment_date"
                value="{{ old('assessment_date', $assessmentDate) }}"
                min="{{ $earliestDate }}"
                aria-describedby="assessment_date_hint"
                max="{{ now()->toDateString() }}"
                required
                class="border border-gray-300 rounded px-3 py-2 text-sm focus:ring focus:ring-blue-200"
            >
            <p id="assessment_date_hint" class="mt-1 text-xs text-gray-500">The day you tested the child. Scores depend on the child's age that day.</p>
            @error('assessment_date')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        @if ($child)
            <div id="live-preview" data-preview-url="{{ route('progress.preview') }}" aria-live="polite"
                 class="mb-6 rounded-xl border border-blue-100 bg-blue-50 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h2 class="text-sm font-bold uppercase tracking-widest text-blue-900">Live score preview · {{ $domainName }}</h2>
                    <span id="preview-status" class="text-xs font-medium text-blue-700">Loading preview...</span>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-center">
                    @foreach ([
                        'preview-answered' => 'Items answered',
                        'preview-raw' => 'Raw score (✓)',
                        'preview-scaled' => 'Scaled score',
                        'preview-standard' => 'Standard score',
                    ] as $previewId => $previewLabel)
                        <div class="rounded-lg bg-white p-3 shadow-sm">
                            <p id="{{ $previewId }}" class="text-2xl font-black text-gray-900">—</p>
                            <p class="text-[11px] font-semibold uppercase text-gray-500">{{ $previewLabel }}</p>
                        </div>
                    @endforeach
                    <div class="col-span-2 md:col-span-1 rounded-lg bg-white p-3 shadow-sm flex flex-col justify-center">
                        <p id="preview-interpretation" class="text-sm font-bold text-[#001f5b] dark:text-blue-300">—</p>
                        <p class="text-[11px] font-semibold uppercase text-gray-500">Domain interpretation</p>
                    </div>
                </div>

                <p id="preview-overall" class="mt-4 text-sm text-blue-900"></p>
                <ul id="preview-warnings" class="hidden mt-3 p-3 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-800 space-y-1"></ul>

                <details class="mt-3">
                    <summary class="cursor-pointer text-sm font-semibold text-blue-800">How is this computed?</summary>
                    <ol id="preview-steps" class="mt-2 space-y-1 text-sm text-gray-700 list-decimal list-inside"></ol>
                </details>
            </div>
        @endif

        {{-- Laid out like the official form on wide screens. Narrower ones (tablets, phones) show one card per item. --}}
        <div class="overflow-hidden rounded-md border border-gray-300 bg-white shadow-md">
            <table class="block w-full border-collapse xl:table xl:table-fixed">
                <colgroup class="hidden xl:table-column-group">
                    <col class="w-12">
                    <col class="w-[18%]">
                    <col>
                    @foreach ($ordinals as $round => $ordinal)
                        <col class="{{ $round === $currentRound ? 'w-32' : 'w-11' }}">
                    @endforeach
                    <col class="w-[24%]">
                </colgroup>
                <thead class="hidden xl:table-header-group">
                    <tr class="bg-gray-200 text-sm uppercase text-gray-800">
                        <th colspan="2" rowspan="2" class="border border-gray-300 px-4 py-3 text-left font-bold">{{ $domainName }}</th>
                        <th rowspan="2" class="border border-gray-300 px-3 py-3 text-left font-bold">Material / Procedure</th>
                        <th colspan="3" class="border border-gray-300 px-2 py-3 text-center font-bold">Present</th>
                        <th rowspan="2" class="border border-gray-300 px-3 py-3 text-left font-bold">Comments</th>
                    </tr>
                    <tr class="bg-gray-100 text-[10px] uppercase text-gray-600">
                        @foreach ($ordinals as $round => $ordinal)
                            <th class="border border-gray-300 py-1 font-bold {{ $round === $currentRound ? 'bg-blue-100 text-blue-700' : '' }}">
                                {{ $ordinal }}@if ($round === $currentRound) Evaluation @endif
                                @if (in_array($round, $completedRounds)) <span class="text-green-600">✓</span> @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody class="block text-sm xl:table-row-group">
                    @forelse($items as $index => $item)
                        @php
                            $restoreInput = session()->hasOldInput();
                            $present = $restoreInput
                                ? old("results.{$item->id}.{$currentRound}")
                                : ($savedResults[$currentRound][$item->id]['present'] ?? null);
                            $savedComment = $restoreInput
                                ? old("comments.{$item->id}", '')
                                : ($savedResults[$currentRound][$item->id]['comments'] ?? '');
                            // The other evaluations' saved marks, which can't be changed here.
                            $savedMarks = collect($ordinals)->map(fn ($ordinal, $round) => match ($savedResults[$round][$item->id]['present'] ?? null) {
                                'check' => '✓',
                                'hyphen' => '—',
                                default => '',
                            })->except($currentRound);
                        @endphp
                        <tr class="grid grid-cols-[1.5rem_1fr] gap-x-2 gap-y-3 border-b border-gray-300 p-4 transition-colors hover:bg-gray-50 xl:table-row xl:p-0">
                            <td class="font-bold xl:border xl:border-gray-300 xl:p-2 xl:text-center">{{ $index + 1 }}.</td>
                            <td class="font-semibold text-gray-800 xl:border xl:border-gray-300 xl:p-3">
                                {{ $item->activity }}
                                @if ($savedMarks->filter()->isNotEmpty())
                                    <span class="mt-1 block text-xs font-normal text-gray-500 xl:hidden">
                                        {{ $savedMarks->filter()->map(fn ($mark, $round) => $ordinals[$round].': '.$mark)->implode(' · ') }}
                                    </span>
                                @endif
                            </td>
                            <td class="col-span-2 text-xs italic text-gray-600 xl:border xl:border-gray-300 xl:p-3">
                                {!! nl2br(e($item->materials_and_procedure)) !!}
                            </td>
                            @foreach ($ordinals as $round => $ordinal)
                                @if ($round === $currentRound)
                                    <td class="col-span-2 xl:border xl:border-gray-300 xl:p-1.5">
                                        <div class="flex gap-1.5">
                                            @foreach ([
                                                'check' => ['✓', 'Present', 'score-check', 'peer-checked:border-emerald-600 peer-checked:bg-emerald-600'],
                                                'hyphen' => ['—', 'Not present', 'score-hyphen', 'peer-checked:border-slate-600 peer-checked:bg-slate-600'],
                                            ] as $value => [$mark, $meaning, $scoreClass, $checkedClass])
                                                <label class="relative flex-1 cursor-pointer" title="{{ $meaning }}">
                                                    <input type="checkbox" name="results[{{ $item->id }}][{{ $round }}]" value="{{ $value }}"
                                                           class="{{ $scoreClass }} peer sr-only" aria-label="Item {{ $index + 1 }}: {{ $meaning }}" @checked($present === $value)>
                                                    <span aria-hidden="true" class="flex h-14 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white text-lg font-bold text-gray-500 transition hover:border-blue-400 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500 peer-checked:text-[#fff] {{ $checkedClass }}">
                                                        {{ $mark }} <span class="text-sm xl:hidden">{{ $meaning }}</span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </td>
                                @else
                                    <td class="hidden border border-gray-300 bg-gray-100 text-center font-bold text-gray-500 xl:table-cell">{{ $savedMarks[$round] }}</td>
                                @endif
                            @endforeach
                            <td class="col-span-2 xl:border xl:border-gray-300 xl:p-2">
                                <textarea name="comments[{{ $item->id }}]" maxlength="5000" rows="3" aria-label="Item {{ $index + 1 }}: comment"
                                          class="block w-full resize-y rounded border border-gray-300 px-2 py-1 text-sm focus:ring focus:ring-blue-200"
                                          placeholder="Add observations...">{{ $savedComment }}</textarea>
                                @error("comments.{$item->id}")
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </td>
                        </tr>
                    @empty
                        <tr class="block xl:table-row">
                            <td colspan="7" class="block px-6 py-10 text-center text-gray-500 xl:table-cell">
                                No checklist items found. Run the seeder first.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                {{-- Cards show the raw score in the live preview instead. --}}
                <tfoot class="hidden xl:table-footer-group">
                    <tr class="bg-gray-100 font-bold text-gray-800">
                        <td colspan="3" class="border border-gray-300 px-4 py-4 text-right text-sm uppercase tracking-widest">Total Score</td>
                        @foreach ($ordinals as $round => $ordinal)
                            <td @if ($round === $currentRound) id="totalScore" @endif class="border border-gray-300 py-3 text-center text-lg">
                                {{ $round < $currentRound ? collect($savedResults[$round])->where('present', 'check')->count() : '' }}
                            </td>
                        @endforeach
                        <td class="border border-gray-300"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-10 flex flex-wrap items-center justify-between gap-4">
            <p class="text-xs italic text-gray-500">
                Only the current evaluation is editable. Previous evaluations show the saved answers (read-only).
            </p>
            <div class="flex flex-wrap gap-3">
                <x-button variant="secondary" :href="route('progress.select-domain', ['child_id' => $child?->id])">Cancel</x-button>
                <x-button type="submit" icon="save">
                    Save {{ $currentRound }}{{ $currentRound == 1 ? 'st' : ($currentRound == 2 ? 'nd' : 'rd') }} Evaluation
                </x-button>
            </div>
        </div>
    </form>
</div>

<script nonce="{{ request()->attributes->get('cspNonce') }}">
    const updateScore = () => {
        document.getElementById('totalScore').textContent = document.querySelectorAll('.score-check:checked').length;
    };

    document.querySelectorAll('.score-check, .score-hyphen').forEach(box => {
        box.addEventListener('change', () => {
            box.closest('tr').querySelectorAll('.score-check, .score-hyphen').forEach(other => {
                if (other !== box) other.checked = false;
            });
            updateScore();
        });
    });

    updateScore();

    (() => {
        const panel = document.getElementById('live-preview');
        const form = document.getElementById('evaluation-form');
        if (!panel || !form) return;

        const savedHint = 'Not saved yet — updates as you mark items.';
        const setText = (id, value) => {
            const element = document.getElementById(id);
            if (element) element.textContent = value ?? '—';
        };
        const renderList = (id, lines) => {
            const list = document.getElementById(id);
            if (!list) return;
            list.replaceChildren(...lines.map((line) => {
                const item = document.createElement('li');
                item.textContent = line;
                return item;
            }));
            if (id === 'preview-warnings') list.classList.toggle('hidden', lines.length === 0);
        };

        let timer = null;
        let controller = null;

        const refreshPreview = () => {
            clearTimeout(timer);
            timer = setTimeout(async () => {
                controller?.abort();
                controller = new AbortController();
                setText('preview-status', 'Updating...');

                try {
                    const response = await fetch(panel.dataset.previewUrl, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        signal: controller.signal,
                    });
                    const data = await response.json();

                    if (!response.ok) {
                        setText('preview-status', [401, 419].includes(response.status)
                            ? 'You were signed out. Your marks are still here.'
                            : data.message ?? 'Preview unavailable.');
                        return;
                    }

                    const domain = data.domain;
                    const explanation = data.explanation;
                    setText('preview-answered', `${domain.items_answered}/${domain.items_total}`);
                    setText('preview-raw', domain.raw_score);
                    setText('preview-scaled', domain.scaled_score);
                    setText('preview-interpretation', domain.interpretation ?? 'Answer every item to score this domain');
                    setText('preview-standard', explanation.standard_score_label);
                    setText('preview-overall', explanation.standard_score_label !== null
                        ? `Overall (Evaluation ${data.round}): ${explanation.overall}`
                        : `${explanation.scored_domains} of 7 domains scored in Evaluation ${data.round}. The standard score appears once all 7 are scored.`);
                    renderList('preview-warnings', explanation.warnings);
                    renderList('preview-steps', explanation.steps);
                    setText('preview-status', savedHint);
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        setText('preview-status', 'Preview unavailable right now. Saving still works.');
                    }
                }
            }, 250);
        };

        form.addEventListener('change', refreshPreview);
        refreshPreview();
    })();
</script>
@endsection