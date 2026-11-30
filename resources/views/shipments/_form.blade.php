@php
    $isCreate = $isCreate ?? false;
    $value = fn ($field, $default = null) => old($field, $shipment->{$field} ?? $default);
    $dateValue = function ($field) use ($shipment) {
        $raw = old($field, $shipment->{$field});
        if (! $raw) {
            return '';
        }
        return $raw instanceof \Carbon\CarbonInterface ? $raw->format('Y-m-d\TH:i') : \Illuminate\Support\Carbon::parse($raw)->format('Y-m-d\TH:i');
    };
@endphp

<div class="stack">
    <div class="card">
        <div class="card__head"><h2>Parties &amp; routing</h2></div>
        <div class="card__body">
            <div class="form-grid form-grid--3">
                <div class="field">
                    <label for="customer_id">Customer <span class="req">*</span></label>
                    <select id="customer_id" name="customer_id" required class="@error('customer_id') is-invalid @enderror">
                        <option value="">Select a customer</option>
                        @foreach ($options['customers'] as $customer)
                            <option value="{{ $customer->id }}" @selected((string) $value('customer_id') === (string) $customer->id)>
                                {{ $customer->name }} — {{ $customer->company }}
                            </option>
                        @endforeach
                    </select>
                    @error('customer_id')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="field">
                    <label for="carrier_id">Carrier <span class="req">*</span></label>
                    <select id="carrier_id" name="carrier_id" required class="@error('carrier_id') is-invalid @enderror">
                        <option value="">Select a carrier</option>
                        @foreach ($options['carriers'] as $carrier)
                            <option value="{{ $carrier->id }}" @selected((string) $value('carrier_id') === (string) $carrier->id)>
                                {{ $carrier->name }} ({{ $carrier->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('carrier_id')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="field">
                    <label for="lane_id">Trade lane <span class="req">*</span></label>
                    <select id="lane_id" name="lane_id" required class="@error('lane_id') is-invalid @enderror">
                        <option value="">Select a lane</option>
                        @foreach ($options['lanes'] as $lane)
                            <option value="{{ $lane->id }}" @selected((string) $value('lane_id') === (string) $lane->id)>
                                {{ $lane->code }} — {{ $lane->name }} ({{ $lane->delay_threshold_hours }} h)
                            </option>
                        @endforeach
                    </select>
                    @error('lane_id')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="field field--full">
                    <label for="reference_number">Customer reference</label>
                    <input id="reference_number" name="reference_number" type="text" value="{{ $value('reference_number') }}"
                           placeholder="Optional purchase order or booking reference" class="@error('reference_number') is-invalid @enderror">
                    @error('reference_number')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="field">
                    <label for="origin_location_id">Origin <span class="req">*</span></label>
                    <select id="origin_location_id" name="origin_location_id" required class="@error('origin_location_id') is-invalid @enderror">
                        <option value="">Select origin</option>
                        @foreach ($options['locations'] as $location)
                            <option value="{{ $location->id }}" @selected((string) $value('origin_location_id') === (string) $location->id)>
                                {{ $location->code }} — {{ $location->name }}, {{ $location->country }}
                            </option>
                        @endforeach
                    </select>
                    @error('origin_location_id')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="field">
                    <label for="destination_location_id">Destination <span class="req">*</span></label>
                    <select id="destination_location_id" name="destination_location_id" required class="@error('destination_location_id') is-invalid @enderror">
                        <option value="">Select destination</option>
                        @foreach ($options['locations'] as $location)
                            <option value="{{ $location->id }}" @selected((string) $value('destination_location_id') === (string) $location->id)>
                                {{ $location->code }} — {{ $location->name }}, {{ $location->country }}
                            </option>
                        @endforeach
                    </select>
                    @error('destination_location_id')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="field">
                    <label for="cargo_type">Cargo type <span class="req">*</span></label>
                    <input id="cargo_type" name="cargo_type" type="text" value="{{ $value('cargo_type') }}"
                           placeholder="e.g. Reefer container, general cargo" required class="@error('cargo_type') is-invalid @enderror">
                    @error('cargo_type')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="field">
                    <label for="weight_kg">Gross weight (kg) <span class="req">*</span></label>
                    <input id="weight_kg" name="weight_kg" type="number" step="0.1" min="0.1"
                           value="{{ $value('weight_kg') }}" required class="@error('weight_kg') is-invalid @enderror">
                    @error('weight_kg')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="field">
                    <label for="volume_m3">Volume (m&sup3;) <span class="req">*</span></label>
                    <input id="volume_m3" name="volume_m3" type="number" step="0.01" min="0"
                           value="{{ $value('volume_m3') }}" required class="@error('volume_m3') is-invalid @enderror">
                    @error('volume_m3')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <h2>Schedule</h2>
            <span class="tag">All times in UTC</span>
        </div>
        <div class="card__body">
            <div class="form-grid form-grid--3">
                <div class="field">
                    <label for="expected_departure">Expected departure (UTC) <span class="req">*</span></label>
                    <input id="expected_departure" name="expected_departure" type="datetime-local"
                           value="{{ $dateValue('expected_departure') }}" required class="@error('expected_departure') is-invalid @enderror">
                    @error('expected_departure')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="field">
                    <label for="expected_arrival">Expected arrival (UTC) <span class="req">*</span></label>
                    <input id="expected_arrival" name="expected_arrival" type="datetime-local"
                           value="{{ $dateValue('expected_arrival') }}" required class="@error('expected_arrival') is-invalid @enderror">
                    @error('expected_arrival')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="field">
                    <label for="estimated_arrival">Current estimate (optional, UTC)</label>
                    <input id="estimated_arrival" name="estimated_arrival" type="datetime-local"
                           value="{{ $dateValue('estimated_arrival') }}" class="@error('estimated_arrival') is-invalid @enderror">
                    <div class="hint">If set after the expected arrival, the delay rules and severity bands kick in automatically.</div>
                    @error('estimated_arrival')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="field field--full">
                    <label for="notes">Operational notes</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Handling instructions, special requirements…"
                              class="@error('notes') is-invalid @enderror">{{ $value('notes') }}</textarea>
                    @error('notes')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    @if ($isCreate)
        <div class="card">
            <div class="card__head">
                <h2>Line items</h2>
                <button class="btn btn--sm btn--ghost" type="button" id="add-item">@include('partials.icon', ['name' => 'plus']) Add item</button>
            </div>
            <div class="card__body card__body--flush">
                <div class="table-wrap">
                    <table class="table table--compact" id="items-table">
                        <thead>
                            <tr>
                                <th style="min-width: 220px;">Description</th>
                                <th style="width: 110px;">Qty</th>
                                <th style="width: 140px;">Weight (kg)</th>
                                <th style="width: 130px;">Volume (m&sup3;)</th>
                                <th style="width: 140px;">HS code</th>
                                <th style="width: 60px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @php($rows = old('items', [['description' => '', 'quantity' => 1, 'weight_kg' => '', 'volume_m3' => '', 'hs_code' => '']]))
                            @foreach ($rows as $index => $item)
                                <tr>
                                    <td><input class="input" type="text" name="items[{{ $index }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Cargo description"></td>
                                    <td><input class="input" type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? 1 }}"></td>
                                    <td><input class="input" type="number" min="0" step="0.1" name="items[{{ $index }}][weight_kg]" value="{{ $item['weight_kg'] ?? '' }}"></td>
                                    <td><input class="input" type="number" min="0" step="0.01" name="items[{{ $index }}][volume_m3]" value="{{ $item['volume_m3'] ?? '' }}"></td>
                                    <td><input class="input" type="text" name="items[{{ $index }}][hs_code]" value="{{ $item['hs_code'] ?? '' }}" placeholder="e.g. 0304.87"></td>
                                    <td><button class="btn btn--sm btn--danger remove-item" type="button">Remove</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <template id="item-template">
                    <tr>
                        <td><input class="input" type="text" name="items[__INDEX__][description]" placeholder="Cargo description"></td>
                        <td><input class="input" type="number" min="1" name="items[__INDEX__][quantity]" value="1"></td>
                        <td><input class="input" type="number" min="0" step="0.1" name="items[__INDEX__][weight_kg]"></td>
                        <td><input class="input" type="number" min="0" step="0.01" name="items[__INDEX__][volume_m3]"></td>
                        <td><input class="input" type="text" name="items[__INDEX__][hs_code]" placeholder="e.g. 0304.87"></td>
                        <td><button class="btn btn--sm btn--danger remove-item" type="button">Remove</button></td>
                    </tr>
                </template>
            </div>
        </div>
    @endif
</div>

<div class="flex gap-8 mt-16">
    <button class="btn btn--primary" type="submit">{{ $isCreate ? 'Create shipment' : 'Save changes' }}</button>
    <a class="btn btn--ghost" href="{{ $shipment->exists ? route('shipments.show', $shipment) : route('shipments.index') }}">Cancel</a>
</div>
