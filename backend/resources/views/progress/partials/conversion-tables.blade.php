{{-- Included inside "How Was This Computed?" (expert-explanation), which defines $roundLabels, $scoreRange, $bandAnchor, $firstSum and $lastSum. --}}
@php
    $standard = $conversionTables['standard_scores'];
@endphp

<section class="mt-12" aria-labelledby="conversion-tables-heading" data-conversion-tables>
    <h3 id="conversion-tables-heading" class="text-2xl font-black text-[#001f5b] text-center mb-2">Score Conversion Tables</h3>
    <p class="text-xs text-gray-700 mb-8 text-center max-w-3xl mx-auto">
        The official tables from the ECCD Checklist Technical and Administration Manual. The expert system scores with these same tables,
        so they always agree with the results above. Highlighted cells hold this child's scores, tagged with the evaluation.
    </p>

    <h4 id="scaled-score-tables" class="scroll-mt-24 text-xl font-black text-[#001f5b] text-center mb-2">Scaled Score Equivalent of Raw Scores Table</h4>
    <div class="text-xs text-gray-700 mb-4 text-center max-w-3xl mx-auto space-y-1">
        <p>
            There is one table for each age band, because a raw score means something different at a different age.
            Use the table for the child's age at test (step 1). Find the raw score in the domain's column; the scaled score starts that row.
        </p>
        <p>
            A range such as 8–9 means each of those raw scores converts to that scaled score. A dash means no raw score converts to it at that age.
            Under each domain name are the raw scores it can have: 0 up to its number of items.
        </p>
    </div>

    @foreach ($conversionTables['age_bands'] as $bandKey => $band)
        <details id="{{ $bandAnchor($bandKey) }}" class="scroll-mt-24 mb-4 rounded-xl border border-gray-200 bg-white shadow-sm" data-age-band="{{ $bandKey }}"
                 @if ($band['ages']) open @endif>
            <summary class="cursor-pointer px-5 py-4 flex flex-wrap items-center justify-between gap-2">
                <span class="font-bold text-gray-900">
                    Ages {{ $band['label'] }} years
                    <span class="font-medium text-gray-500">· {{ $band['range'] }}</span>
                </span>
                @if ($band['ages'])
                    <span class="flex flex-wrap gap-2">
                        @foreach ($band['ages'] as $round => $age)
                            <span class="rounded-full bg-[#001f5b] px-2.5 py-0.5 text-xs font-bold text-white">
                                {{ $roundLabels[$round] }}<span class="sr-only"> evaluation at age</span><span aria-hidden="true"> ·</span> {{ $age }}
                            </span>
                        @endforeach
                    </span>
                @else
                    <span class="text-sm font-medium text-gray-500">No evaluation at this age</span>
                @endif
            </summary>

            <div class="px-5 pb-5">
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="w-full min-w-[720px] text-sm text-center">
                        <caption class="sr-only">Scaled Score Equivalent of Raw Scores Table, ages {{ $band['label'] }} years</caption>
                        <thead class="bg-gray-50 text-[11px] font-bold uppercase text-gray-500">
                            <tr>
                                <th scope="col" class="px-2 py-3">Scaled Score</th>
                                @foreach ($conversionTables['domains'] as $domainKey => $domainLabel)
                                    <th scope="col" class="px-2 py-3">
                                        {{ $domainLabel }}
                                        <span class="block font-medium normal-case">raw score (0–{{ $conversionTables['item_counts'][$domainKey] }})</span>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($band['rows'] as $scaled => $cells)
                                <tr>
                                    <th scope="row" class="bg-gray-50 px-2 py-1.5 font-black text-[#001f5b] tabular-nums">{{ $scaled }}</th>
                                    @foreach ($cells as $domainKey => $cell)
                                        <td @class([
                                                'px-2 py-1.5 tabular-nums',
                                                'bg-yellow-200 font-black text-[#001f5b] ring-2 ring-inset ring-[#001f5b]' => $cell['rounds'],
                                                'text-gray-800' => ! $cell['rounds'] && $cell['raw'],
                                                'text-gray-300' => ! $cell['raw'],
                                            ])
                                            @if ($cell['rounds']) data-child-score="{{ $domainKey }}" @endif>
                                            @if ($cell['raw'])
                                                {{ $scoreRange(...$cell['raw']) }}
                                            @else
                                                <span aria-hidden="true">-</span><span class="sr-only">none</span>
                                            @endif
                                            @foreach ($cell['rounds'] as $round)
                                                <x-evaluation-tag :round="$round" />
                                            @endforeach
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </details>
    @endforeach

    <div id="scaled-score-interpretation" class="scroll-mt-24 mt-6 max-w-2xl mx-auto overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="w-full text-sm">
            <caption class="px-4 pt-3 pb-2 text-left text-xs font-bold text-gray-700">
                Table 6. Interpretation of the Scaled Scores
                <span class="block font-medium text-gray-500">Scaled scores range from 1 to 19, with a mean of 10 and a standard deviation of 3.</span>
            </caption>
            <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                <tr>
                    <th scope="col" class="px-4 py-2 text-center">Scaled Score</th>
                    <th scope="col" class="px-4 py-2 text-left">Interpretation</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($conversionTables['scaled_interpretations'] as $range)
                    <tr>
                        <td class="px-4 py-2 text-center font-bold text-[#001f5b] tabular-nums">{{ $scoreRange($range['min'], $range['max']) }}</td>
                        <td class="px-4 py-2 text-gray-700">{{ $range['interpretation'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h4 id="standard-score-table" class="scroll-mt-24 mt-12 text-xl font-black text-[#001f5b] text-center mb-2">Standard Score Equivalent of Sums of Scaled Scores Table</h4>
    <div class="text-xs text-gray-700 mb-4 text-center max-w-3xl mx-auto space-y-1">
        <p>Add the scaled scores of the seven domains (step 4) and find the sum below. The standard score, or Development Index, is next to it (step 5). This table is the same for every age.</p>
        <p>In theory a sum can be anywhere from 7 to 133, but the manual's table lists sums {{ $firstSum }} to {{ $lastSum }} only.</p>
    </div>

    <details class="mb-4 rounded-xl border border-gray-200 bg-white shadow-sm" data-standard-score-table
             @if ($standard['sums']) open @endif>
        <summary class="cursor-pointer px-5 py-4 flex flex-wrap items-center justify-between gap-2">
            <span class="font-bold text-gray-900">
                Sums of scaled scores {{ $firstSum }}–{{ $lastSum }}
            </span>
            @if ($standard['sums'])
                <span class="flex flex-wrap gap-2">
                    @foreach ($standard['sums'] as $round => $sum)
                        <span class="rounded-full bg-[#001f5b] px-2.5 py-0.5 text-xs font-bold text-white">
                            {{ $roundLabels[$round] }}<span class="sr-only"> evaluation,</span><span aria-hidden="true"> ·</span> sum {{ $sum }}
                        </span>
                    @endforeach
                </span>
            @else
                <span class="text-sm font-medium text-gray-500">No sum yet: all 7 domains must be scored</span>
            @endif
        </summary>

        <div class="px-5 pb-5 space-y-5">
            @if ($standard['outside'])
                <ul class="p-4 bg-blue-50 border border-blue-200 rounded-lg text-sm text-blue-900 space-y-1" data-sums-outside-table>
                    @foreach ($standard['outside'] as $round => $outside)
                        @php
                            $where = $outside['sum'] < $firstSum ? "below this table's lowest sum ({$firstSum})" : "above this table's highest sum ({$lastSum})";
                        @endphp
                        <li>
                            {{ $roundLabels[$round] }} evaluation: the sum of scaled scores ({{ $outside['sum'] }}) is {{ $where }}.
                            The manual gives no exact standard score for it, so it is recorded as <strong>{{ $outside['standard'] }}</strong>: {{ $outside['interpretation'] }}.
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                @foreach (array_chunk($standard['rows'], 14, true) as $chunk)
                    <div class="overflow-hidden rounded-lg border border-gray-200">
                        <table class="w-full text-sm text-center">
                            <caption class="sr-only">Sums of scaled scores {{ array_key_first($chunk) }} to {{ array_key_last($chunk) }}</caption>
                            <thead class="bg-gray-50 text-[10px] font-bold uppercase leading-tight text-gray-500">
                                <tr>
                                    <th scope="col" class="px-2 py-2">Sum of Scaled Scores</th>
                                    <th scope="col" class="px-2 py-2">Standard Score</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($chunk as $sum => $row)
                                    <tr @class(['bg-yellow-200' => $row['rounds']]) @if ($row['rounds']) data-child-sum="{{ $sum }}" @endif>
                                        <th scope="row" @class(['px-2 py-1 tabular-nums', 'font-black text-[#001f5b]' => $row['rounds'], 'font-semibold text-gray-700' => ! $row['rounds']])>{{ $sum }}</th>
                                        <td class="px-2 py-1 font-bold text-[#001f5b] tabular-nums">
                                            {{ $row['standard'] }}
                                            @foreach ($row['rounds'] as $round)
                                                <x-evaluation-tag :round="$round" />
                                            @endforeach
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>

            <div id="standard-score-interpretation" class="scroll-mt-24 max-w-3xl mx-auto overflow-x-auto rounded-lg border border-gray-200">
                <table class="w-full text-sm">
                    <caption class="px-4 pt-3 pb-2 text-left text-xs font-bold text-gray-700">
                        Interpretation of Standard Score or Development Index
                        <span class="block font-medium text-gray-500">Standard scores have a mean of 100 and a standard deviation of 15.</span>
                    </caption>
                    <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                        <tr>
                            <th scope="col" class="px-4 py-2 text-center">Sum of Scaled Scores</th>
                            <th scope="col" class="px-4 py-2 text-center">Standard Score</th>
                            <th scope="col" class="px-4 py-2 text-left">Interpretation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($conversionTables['standard_interpretations'] as $range)
                            <tr @class(['bg-yellow-200' => $range['rounds']]) @if ($range['rounds']) data-child-interpretation @endif>
                                <td class="px-4 py-2 text-center text-gray-700 tabular-nums">{{ $scoreRange(...$range['sums']) }}</td>
                                <td class="px-4 py-2 text-center font-bold text-[#001f5b] tabular-nums">{{ $scoreRange($range['min'], $range['max']) }}</td>
                                <td class="px-4 py-2 text-gray-700">
                                    {{ $range['interpretation'] }}
                                    @foreach ($range['rounds'] as $round)
                                        <x-evaluation-tag :round="$round" />
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </details>
</section>
