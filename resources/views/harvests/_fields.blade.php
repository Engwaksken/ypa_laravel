{{-- Shared harvest fields used by the index modal and the standalone create page. --}}
@php($contractItem = $contractItem ?? null)
<div class="row g-3">
    @if($contractItem)
        <input type="hidden" name="contract_id" value="{{ $contractItem->contract_id }}" id="harvestContractId" data-contract-id="{{ $contractItem->contract_id }}">
        <input type="hidden" name="contract_item_id" value="{{ $contractItem->id }}">
    @else
        <div class="col-md-12">
            <label class="form-label" for="harvestContract">Contract <span class="text-danger">*</span></label>
            <select name="contract_id" id="harvestContract" class="form-select" required>
                <option value="">Select contract</option>
                @foreach($contracts as $contract)
                    <option value="{{ $contract->id }}" @selected((string) old('contract_id') === (string) $contract->id)>
                        {{ $contract->contract_number }} - {{ strtolower((string) $contract->contract_for) === 'group' ? optional($contract->group)->group_name : optional($contract->member)->full_name }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="col-12">
        <div id="harvestAvailability" class="alert alert-light border py-2 mb-0" role="status" aria-live="polite">
            Select a contract and harvest type to view the available balance.
        </div>
    </div>

    <div class="col-md-4">
        <label class="form-label" for="harvestType">Harvest Type <span class="text-danger">*</span></label>
        <select name="harvest_type" id="harvestType" class="form-select" required>
            @foreach(['Cash','Bags','Goats','Monthly Payout','Profit'] as $type)
                <option value="{{ $type }}" @selected(old('harvest_type', 'Cash') === $type)>{{ $type }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="harvestDate">Harvest Date <span class="text-danger">*</span></label>
        <input type="date" name="harvest_date" id="harvestDate" value="{{ old('harvest_date', now()->format('Y-m-d')) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="harvestAmount">Amount</label>
        <input type="number" step="0.01" min="0" name="amount_harvested" id="harvestAmount" value="{{ old('amount_harvested', optional($contractItem)->balance_amount ?? optional($contractItem)->harvest_amount ?? '') }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="harvestQuantity">Quantity</label>
        <input type="number" step="0.01" min="0" name="quantity_harvested" id="harvestQuantity" value="{{ old('quantity_harvested', optional($contractItem)->balance_quantity ?? '') }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="harvestGoats">Goats</label>
        <input type="number" step="1" min="0" name="number_of_goats_harvested" id="harvestGoats" value="{{ old('number_of_goats_harvested') }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="harvestPeriods">Periods Due</label>
        <input type="number" step="1" min="1" name="periods_due" id="harvestPeriods" value="{{ old('periods_due', 1) }}" class="form-control">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="harvestPaymentMethod">Payment Method</label>
        <select name="payment_method" id="harvestPaymentMethod" class="form-select">
            <option value="">Select payment method</option>
            @foreach($paymentMethods ?? [] as $method)
                <option value="{{ $method->method_name }}" @selected(old('payment_method') === $method->method_name)>{{ $method->method_name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="harvestPaymentReference">Payment Reference</label>
        <input type="text" name="payment_reference" id="harvestPaymentReference" value="{{ old('payment_reference') }}" class="form-control">
    </div>
    <div class="col-12">
        <label class="form-label" for="harvestNotes">Notes</label>
        <textarea name="notes" id="harvestNotes" rows="3" class="form-control">{{ old('notes') }}</textarea>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const contractField = document.getElementById('harvestContract');
    const itemIdField = document.querySelector('[name="contract_item_id"]');
    const typeField = document.getElementById('harvestType');
    const amountField = document.getElementById('harvestAmount');
    const quantityField = document.getElementById('harvestQuantity');
    const goatsField = document.getElementById('harvestGoats');
    const output = document.getElementById('harvestAvailability');
    if (!output || !typeField) return;

    const values = { amount: 0, quantity: 0, goats: 0 };
    const money = value => 'UGX ' + Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    function renderAvailability() {
        const type = typeField.value;
        let label, available, input;
        if (type === 'Bags') { label = 'Available quantity'; available = values.quantity; input = quantityField; }
        else if (type === 'Goats') { label = 'Available goats'; available = values.goats; input = goatsField; }
        else { label = 'Available amount'; available = values.amount; input = amountField; }
        [amountField, quantityField, goatsField].forEach(field => { if (field) field.removeAttribute('max'); });
        if (input && available > 0) input.max = available;
        const formatted = type === 'Bags' || type === 'Goats'
            ? Number(available || 0).toLocaleString(undefined, { maximumFractionDigits: 2 })
            : money(available);
        output.innerHTML = '<strong>' + label + ':</strong> ' + formatted + (values.items_count ? ' <span class="text-muted">across ' + values.items_count + ' contract item(s)</span>' : ' <span class="text-muted">No item balances found for this contract</span>');
    }
    async function loadAvailability() {
        const contractId = contractField?.value || itemIdField?.dataset.contractId;
        if (!contractId) {
            values.amount = values.quantity = values.goats = values.items_count = 0;
            renderAvailability();
            return;
        }
        output.textContent = 'Loading available contract balance...';
        const url = '{{ route('harvests.contract-availability', ['contract' => '__CONTRACT__']) }}'.replace('__CONTRACT__', encodeURIComponent(contractId));
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Could not load this contract balance.');
            const data = await response.json();
            values.amount = Number(data.amount || 0);
            values.quantity = Number(data.quantity || 0);
            values.goats = Number(data.goats || 0);
            values.items_count = Number(data.items_count || 0);
            renderAvailability();
        } catch (error) {
            output.textContent = error.message || 'Could not load this contract balance.';
        }
    }
    contractField?.addEventListener('change', loadAvailability);
    typeField.addEventListener('change', renderAvailability);
    loadAvailability();
})();
</script>
@endpush
