@php
    $roundLabels = [1 => '1st', 2 => '2nd', 3 => '3rd'];
    $latestExplainedRound = $explanations ? max(array_keys($explanations)) : null;
    // Also used by the conversion tables included below.
    $scoreRange = fn (?int $min, ?int $max) => match (true) {
        $min === null => "{$max} and below",
        $max === null => "{$min} and above",
        $min === $max => (string) $min,
        default => "{$min}–{$max}",
    };
    $bandAnchor = fn (string $bandKey) => 'age-band-'.str_replace('.', '-', $bandKey);
    $standardRows = $conversionTables['standard_scores']['rows'];
    $firstSum = array_key_first($standardRows);
    $lastSum = array_key_last($standardRows);
    $itemCounts = $conversionTables['item_counts'];
    $chartColumns = [3 => '3 years & 1 month', 4 => '4 years', 5 => '5 years'];
    $link = 'underline decoration-dotted underline-offset-2 hover:text-[#001f5b]';
@endphp

<section class="mt-16" aria-labelledby="expert-explanation-heading" data-expert-explanation>
    <h2 id="expert-explanation-heading" class="text-4xl font-black text-[#001f5b] text-center italic mb-2">How Was This Computed?</h2>
    <p class="text-xs text-gray-700 mb-8 text-center max-w-3xl mx-auto">
        The expert system scores the checklist the way the ECCD Checklist Technical and Administration Manual tells examiners to,
        in the six steps below and with the manual's own conversion tables. Open an evaluation to see each step worked out for this child.
    </p>

    {{-- The manual's scoring procedure, step by step. --}}
    <h3 class="text-2xl font-black text-[#001f5b] text-center mb-2">The ECCD Scoring Procedure</h3>
    <p class="text-xs text-gray-700 mb-6 text-center">From the manual's "How to score" and "Interpretation of the scores".</p>

    <ol class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mb-12" data-scoring-procedure>
        <li class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="flex items-center gap-3 font-bold text-gray-900">
                <span class="w-7 h-7 shrink-0 rounded-full bg-[#001f5b] text-white flex items-center justify-center text-xs font-black">1</span>
                Compute the child's age
            </p>
            <p class="mt-3 text-sm text-gray-700">
                Subtract the date of birth from the date the test was administered: year, month and day.
                <strong>Each month is 30 days</strong>, and the months and years are <strong>not rounded off</strong>.
            </p>
            <p class="mt-2 text-xs text-gray-500">
                Manual example: 2001-03-12 − 1998-05-17 = 2 years 9 months 25 days, written as 2.9 years.
                Child's Record 2 is for ages 3 years 1 month to 5 years 11 months.
            </p>
        </li>

        <li class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="flex items-center gap-3 font-bold text-gray-900">
                <span class="w-7 h-7 shrink-0 rounded-full bg-[#001f5b] text-white flex items-center justify-center text-xs font-black">2</span>
                Mark the items and count the raw scores
            </p>
            <p class="mt-3 text-sm text-gray-700">
                Administer all the items. Mark <strong>✓</strong> when the behaviour or response is present and <strong>—</strong> when it is not yet present or observed.
                If the child tries but does not succeed, it is scored —. The number of ✓ in a domain is its <strong>raw score</strong> (the form's "Total Score").
            </p>
            <p class="mt-2 text-xs text-gray-500">
                The checklist has {{ array_sum($itemCounts) }} items: {{ collect($conversionTables['domains'])->map(fn ($label, $key) => "{$label} {$itemCounts[$key]}")->implode(', ') }}.
                LittleStep scores a domain once every item in it is answered.
            </p>
        </li>

        <li class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="flex items-center gap-3 font-bold text-gray-900">
                <span class="w-7 h-7 shrink-0 rounded-full bg-[#001f5b] text-white flex items-center justify-center text-xs font-black">3</span>
                Convert raw scores to scaled scores
            </p>
            <p class="mt-3 text-sm text-gray-700">
                Use the <a href="#scaled-score-tables" class="{{ $link }}">Scaled Score Equivalent of Raw Scores Table</a> for the child's age:
                3.1–4.0, 4.1–5.0 or 5.1–5.11. Find the raw score in the domain's column. The <strong>scaled score</strong> is printed at the start of that row.
            </p>
            <p class="mt-2 text-xs text-gray-500">
                Scaled scores range from 1 to 19, with a mean of 10 and a standard deviation of 3.
                <a href="#scaled-score-interpretation" class="{{ $link }}">Table 6</a> gives their meaning: 7–13 is average development.
            </p>
        </li>

        <li class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="flex items-center gap-3 font-bold text-gray-900">
                <span class="w-7 h-7 shrink-0 rounded-full bg-[#001f5b] text-white flex items-center justify-center text-xs font-black">4</span>
                Add the scaled scores
            </p>
            <p class="mt-3 text-sm text-gray-700">
                Add the scaled scores of all seven domains. This is the <strong>Sum of Scaled Scores</strong>.
            </p>
            <p class="mt-2 text-xs text-gray-500">
                In theory the sum cannot be less than 7 or more than 133. All seven domains need a scaled score first.
            </p>
        </li>

        <li class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="flex items-center gap-3 font-bold text-gray-900">
                <span class="w-7 h-7 shrink-0 rounded-full bg-[#001f5b] text-white flex items-center justify-center text-xs font-black">5</span>
                Find the standard score
            </p>
            <p class="mt-3 text-sm text-gray-700">
                Look up the sum in the <a href="#standard-score-table" class="{{ $link }}">Standard Score Equivalent of Sums of Scaled Scores Table</a>.
                The number next to it is the <strong>Standard Score</strong>, also called the Development Index. The table is the same for every age.
            </p>
            <p class="mt-2 text-xs text-gray-500">
                Standard scores have a mean of 100 and a standard deviation of 15. The table lists sums {{ $firstSum }} to {{ $lastSum }}
                (standard scores {{ $standardRows[$firstSum]['standard'] }} to {{ $standardRows[$lastSum]['standard'] }}). The manual gives no number for a sum outside it,
                so LittleStep records it as "below {{ $standardRows[$firstSum]['standard'] }}" or "above {{ $standardRows[$lastSum]['standard'] }}".
            </p>
        </li>

        <li class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="flex items-center gap-3 font-bold text-gray-900">
                <span class="w-7 h-7 shrink-0 rounded-full bg-[#001f5b] text-white flex items-center justify-center text-xs font-black">6</span>
                Interpret and plot the scores
            </p>
            <p class="mt-3 text-sm text-gray-700">
                Read the meaning of the standard score in the <a href="#standard-score-interpretation" class="{{ $link }}">Interpretation of Standard Score or Development Index</a> table,
                and of each scaled score in Table 6. Mark an <strong>x</strong> for each score on the Scaled Scores and Standard Scores charts and connect the x's.
            </p>
            <p class="mt-2 text-xs text-gray-500">
                On the Standard Scores chart the x goes in the column for the child's age (3 years &amp; 1 month, 4 years or 5 years).
                The charts' lowest band reads "Re-test after 3 to 6 months".
            </p>
        </li>
    </ol>

    {{-- Each evaluation worked out. --}}
    <h3 class="text-2xl font-black text-[#001f5b] text-center mb-2">Each Evaluation, Step by Step</h3>
    <p class="text-xs text-gray-700 mb-6 text-center">The same six steps with this child's answers.</p>

    @forelse ($explanations as $round => $explanation)
        @php
            $bandKey = $computedByRound[$round]['age']['band'] ?? null;
            $band = $conversionTables['age_bands'][$bandKey] ?? null;
            $subtraction = $ageSubtractions[$round] ?? null;
            $overallRange = collect($conversionTables['standard_interpretations'])
                ->first(fn (array $range) => in_array($round, $range['rounds'], true));
            $sum = $explanation['sum_scaled_score'];
            $standardScore = $explanation['standard_score'];
            $scaledCount = count(array_filter(array_column($explanation['domains'], 'scaled_score'), fn ($scaled) => $scaled !== null));
        @endphp
        <details class="mb-4 rounded-xl border border-gray-200 bg-white shadow-sm" data-explanation-round="{{ $round }}"
                 @if ($round === $latestExplainedRound) open @endif>
            <summary class="cursor-pointer px-5 py-4 flex flex-wrap items-center justify-between gap-2">
                <span class="font-bold text-gray-900">
                    {{ $roundLabels[$round] }} Evaluation
                    <span class="font-medium text-gray-500">
                        · {{ \Carbon\Carbon::parse($explanation['evaluation_date'])->format('F d, Y') }}
                        @if ($explanation['age']) · Age {{ $explanation['age']['label'] }} @endif
                    </span>
                </span>
                <span class="text-sm font-semibold text-[#001f5b]">
                    @if ($explanation['standard_score_label'] !== null)
                        Standard score {{ $explanation['standard_score_label'] }} — {{ $explanation['overall'] }}
                    @else
                        {{ $explanation['scored_domains'] }} of 7 domains scored
                    @endif
                </span>
            </summary>

            <div class="px-5 pb-5 space-y-6">
                @if ($explanation['warnings'])
                    <ul class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-800 space-y-1">
                        @foreach ($explanation['warnings'] as $warning)
                            <li>⚠ {{ $warning }}</li>
                        @endforeach
                    </ul>
                @endif

                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-gray-500 mb-2">In short</p>
                    <ol class="space-y-2 text-sm text-gray-700">
                        @foreach ($explanation['steps'] as $step)
                            <li class="flex gap-3">
                                <span class="w-6 h-6 shrink-0 rounded-full bg-blue-50 text-blue-700 flex items-center justify-center text-xs font-bold">{{ $loop->iteration }}</span>
                                <span class="pt-0.5">{{ $step }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                {{-- Step 1: the age, subtracted the way the manual shows it. --}}
                @if ($subtraction)
                    @php
                        ['tested' => $tested, 'birth' => $birth, 'age' => $age] = $subtraction;
                        $monthsLeft = $tested['month'] - ($subtraction['borrowed_month'] ? 1 : 0);
                        $yearsLeft = $tested['year'] - ($subtraction['borrowed_year'] ? 1 : 0);
                    @endphp
                    <div class="rounded-lg border border-gray-200 p-4" data-age-working>
                        <p class="font-bold text-gray-900 mb-3">Step 1 · Age at test</p>
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                            <div class="overflow-x-auto rounded-lg border border-gray-200">
                                <table class="w-full text-sm text-center">
                                    <caption class="sr-only">Child's age: date tested minus date of birth</caption>
                                    <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                                        <tr>
                                            <th scope="col" class="px-3 py-2"><span class="sr-only">Date</span></th>
                                            <th scope="col" class="px-3 py-2">Year</th>
                                            <th scope="col" class="px-3 py-2">Month</th>
                                            <th scope="col" class="px-3 py-2">Day</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 tabular-nums">
                                        <tr>
                                            <th scope="row" class="px-3 py-2 text-left font-semibold text-gray-700">Date Tested</th>
                                            <td class="px-3 py-2">{{ $tested['year'] }}</td>
                                            <td class="px-3 py-2">{{ sprintf('%02d', $tested['month']) }}</td>
                                            <td class="px-3 py-2">{{ sprintf('%02d', $tested['day']) }}</td>
                                        </tr>
                                        <tr>
                                            <th scope="row" class="px-3 py-2 text-left font-semibold text-gray-700">− Date of Birth</th>
                                            <td class="px-3 py-2">{{ $birth['year'] }}</td>
                                            <td class="px-3 py-2">{{ sprintf('%02d', $birth['month']) }}</td>
                                            <td class="px-3 py-2">{{ sprintf('%02d', $birth['day']) }}</td>
                                        </tr>
                                        <tr class="bg-yellow-100 font-black text-[#001f5b]">
                                            <th scope="row" class="px-3 py-2 text-left">Child's Age</th>
                                            <td class="px-3 py-2">{{ $age['years'] }}</td>
                                            <td class="px-3 py-2">{{ sprintf('%02d', $age['months']) }}</td>
                                            <td class="px-3 py-2">{{ sprintf('%02d', $age['days']) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <ul class="space-y-1.5 text-sm text-gray-700">
                                <li>
                                    <strong>Days:</strong>
                                    @if ($subtraction['borrowed_month'])
                                        {{ $tested['day'] }} is less than {{ $birth['day'] }}, so 1 month is borrowed as 30 days:
                                        {{ $tested['day'] }} + 30 − {{ $birth['day'] }} = {{ $age['days'] }}.
                                    @else
                                        {{ $tested['day'] }} − {{ $birth['day'] }} = {{ $age['days'] }}.
                                    @endif
                                </li>
                                <li>
                                    <strong>Months:</strong>
                                    @if ($subtraction['borrowed_month'])
                                        {{ $tested['month'] }} − 1 (lent to the days) = {{ $monthsLeft }}.
                                    @endif
                                    @if ($subtraction['borrowed_year'])
                                        {{ $monthsLeft }} is less than {{ $birth['month'] }}, so 1 year is borrowed as 12 months:
                                        {{ $monthsLeft }} + 12 − {{ $birth['month'] }} = {{ $age['months'] }}.
                                    @else
                                        {{ $monthsLeft }} − {{ $birth['month'] }} = {{ $age['months'] }}.
                                    @endif
                                </li>
                                <li>
                                    <strong>Years:</strong>
                                    @if ($subtraction['borrowed_year'])
                                        {{ $tested['year'] }} − 1 (lent to the months) − {{ $birth['year'] }} = {{ $age['years'] }}.
                                    @else
                                        {{ $tested['year'] }} − {{ $birth['year'] }} = {{ $age['years'] }}.
                                    @endif
                                </li>
                                <li class="pt-1">
                                    The child was <strong>{{ $age['years'] }} years {{ $age['months'] }} months {{ $age['days'] }} days</strong> old, with nothing rounded off.
                                    @if ($band)
                                        That is in age band <strong>{{ $band['label'] }}</strong> ({{ $band['range'] }}), so the
                                        <a href="#{{ $bandAnchor($bandKey) }}" class="{{ $link }}">{{ $band['label'] }} scaled-score table</a> is used.
                                    @else
                                        That is outside Child's Record 2 (3 years 1 month to 5 years 11 months), so no scaled-score table applies.
                                    @endif
                                </li>
                            </ul>
                        </div>
                    </div>
                @endif

                {{-- Steps 2 and 3: raw score per domain, found in the age band's table. --}}
                <div class="rounded-lg border border-gray-200 p-4">
                    <p class="font-bold text-gray-900 mb-1">Steps 2 and 3 · Raw scores and scaled scores</p>
                    <p class="text-xs text-gray-500 mb-3">
                        The raw score is the number of ✓ items. It is found in the domain's column of the
                        {{ $band ? $band['label'] : 'age band' }} table; the scaled score starts that row, and Table 6 gives its meaning.
                    </p>
                    <div class="overflow-x-auto rounded-lg border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200 text-sm" data-domain-working>
                            <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left">Domain</th>
                                    <th scope="col" class="px-4 py-3 text-center">Answered</th>
                                    <th scope="col" class="px-4 py-3 text-center">Raw score (✓)</th>
                                    <th scope="col" class="px-4 py-3 text-center">Raw scores in that table row</th>
                                    <th scope="col" class="px-4 py-3 text-center">Scaled score</th>
                                    <th scope="col" class="px-4 py-3 text-left">Interpretation (Table 6)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($explanation['domains'] as $domainKey => $domain)
                                    @php
                                        $tableRow = ($band && $domain['scaled_score'] !== null)
                                            ? $band['rows'][$domain['scaled_score']][$domainKey]['raw'] ?? null
                                            : null;
                                    @endphp
                                    <tr>
                                        <th scope="row" class="px-4 py-3 text-left font-semibold text-gray-900">{{ $domain['label'] }}</th>
                                        <td class="px-4 py-3 text-center text-gray-600 tabular-nums">{{ $domain['items_answered'] }}/{{ $domain['items_total'] }}</td>
                                        <td class="px-4 py-3 text-center text-gray-900 tabular-nums">{{ $domain['raw_score'] ?? '—' }}</td>
                                        <td class="px-4 py-3 text-center text-gray-600 tabular-nums" data-table-row="{{ $domainKey }}">{{ $tableRow ? $scoreRange(...$tableRow) : '—' }}</td>
                                        <td class="px-4 py-3 text-center font-black text-[#001f5b] tabular-nums">{{ $domain['scaled_score'] ?? '—' }}</td>
                                        <td class="px-4 py-3 text-gray-700">{{ $domain['interpretation'] ?? 'Not scored yet' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Steps 4 to 6: the sum, the standard score, its meaning and where it is plotted. --}}
                <div class="rounded-lg border border-gray-200 p-4" data-standard-working>
                    <p class="font-bold text-gray-900 mb-3">Steps 4 to 6 · Sum, standard score and interpretation</p>
                    <ul class="space-y-2 text-sm text-gray-700">
                        <li>
                            <strong>Sum of scaled scores:</strong>
                            @if ($sum !== null)
                                {{ implode(' + ', array_column($explanation['domains'], 'scaled_score')) }} = <strong>{{ $sum }}</strong>.
                            @else
                                not yet. Scaled scores so far: {{ $scaledCount }} of 7 domains.
                            @endif
                        </li>
                        <li>
                            <strong>Standard score:</strong>
                            @if ($standardScore !== null)
                                a sum of {{ $sum }} is <strong>{{ $standardScore }}</strong> in the <a href="#standard-score-table" class="{{ $link }}">Standard Score Equivalent table</a>.
                            @elseif ($explanation['standard_score_label'] !== null)
                                a sum of {{ $sum }} is {{ $sum < $firstSum ? 'below' : 'above' }} the table's sums ({{ $firstSum }} to {{ $lastSum }}),
                                so it is recorded as <strong>{{ $explanation['standard_score_label'] }}</strong>.
                            @else
                                available once the sum is known.
                            @endif
                        </li>
                        <li>
                            <strong>Interpretation:</strong>
                            @if ($overallRange)
                                {{ $explanation['standard_score_label'] }} is in the "{{ $scoreRange($overallRange['min'], $overallRange['max']) }}" row of the
                                <a href="#standard-score-interpretation" class="{{ $link }}">Interpretation of Standard Score table</a>:
                                <strong>{{ $overallRange['interpretation'] }}</strong>.
                            @else
                                available once the standard score is known.
                            @endif
                        </li>
                        <li>
                            <strong>Charts:</strong>
                            @if ($scaledCount > 0)
                                each scaled score is marked on the {{ $roundLabels[$round] }} evaluation's Scaled Scores panel.
                            @else
                                nothing to mark yet.
                            @endif
                            @if ($standardScore !== null && isset($chartColumns[$explanation['age']['years'] ?? null]))
                                The standard score is marked at {{ $standardScore }} in the "{{ $chartColumns[$explanation['age']['years']] }}" column of the Standard Scores chart.
                            @elseif ($explanation['standard_score_label'] !== null)
                                A "{{ $explanation['standard_score_label'] }}" result has no exact number, so it is not marked on the Standard Scores chart.
                            @endif
                        </li>
                    </ul>
                </div>
            </div>
        </details>
    @empty
        <p class="text-sm text-gray-500 text-center">This child hasn't been evaluated yet.</p>
    @endforelse

    @include('progress.partials.conversion-tables')

    <div class="mt-12" data-focus-items>
        <h3 class="text-2xl font-black text-[#001f5b] text-center mb-2">Focus Items for the Next Evaluation</h3>
        <p class="text-xs text-gray-700 mb-6 text-center">
            Checklist items marked — (not yet present) in the latest evaluation of each domain.
        </p>

        @if ($skillsToPractice)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($skillsToPractice as $domainSkills)
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <p class="font-bold text-gray-900">{{ $domainSkills['label'] }}</p>
                        <p class="text-xs text-gray-500 mb-3">{{ $roundLabels[$domainSkills['round']] }} evaluation · {{ count($domainSkills['items']) }} item(s)</p>
                        <ul class="space-y-1 text-sm text-gray-700">
                            @foreach ($domainSkills['items'] as $item)
                                <li class="flex gap-2">
                                    <span class="text-gray-400 font-semibold">{{ $item['item_number'] ?? '•' }}.</span>
                                    <span>{{ $item['activity'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-500 text-center">No items are marked — yet.</p>
        @endif
    </div>
</section>
