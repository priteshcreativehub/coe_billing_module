const servicesTableBody = document.getElementById('servicesTableBody');
const addRowBtn = document.getElementById('addRowBtn');
const paymentMode = document.getElementById('payment_mode');
const transactionFieldWrap = document.getElementById('transactionFieldWrap');
const transactionId = document.getElementById('transaction_id');
const dobInput = document.getElementById('dob');
const ageDisplay = document.getElementById('age_display');
const ageValueInput = document.getElementById('age_value');
const ageUnitInput = document.getElementById('age_unit');

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

function buildServiceOptions(selectedId = '') {
    let options = '<option value="">Select Service</option>';
    services.forEach(service => {
        const selected = String(selectedId) === String(service.id) ? 'selected' : '';
        options += `<option value="${service.id}" data-gross="${service.gross_amount}" ${selected}>${escapeHtml(service.service_name)}</option>`;
    });
    return options;
}

function renumberRows() {
    const rows = servicesTableBody.querySelectorAll('tr');
    rows.forEach((row, index) => {
        row.querySelector('.sr-no').textContent = index + 1;
    });
}

function calculateAllTotals() {
    let subTotal = 0;
    let netReceivable = 0;

    const rows = servicesTableBody.querySelectorAll('tr');

    rows.forEach(row => {
        const units = parseFloat(row.querySelector('.units')?.value || 0);
        const gross = parseFloat(row.querySelector('.gross')?.value || 0);
        const amount = parseFloat(row.querySelector('.amount')?.value || 0);

        subTotal += gross * units;
        netReceivable += amount;
    });

    const totalDiscount = subTotal - netReceivable;

    document.getElementById('sub_total_text').textContent = subTotal.toFixed(2);
    document.getElementById('total_discount_text').textContent = totalDiscount.toFixed(2);
    document.getElementById('net_receivable_text').textContent = netReceivable.toFixed(2);

    document.getElementById('sub_total').value = subTotal.toFixed(2);
    document.getElementById('total_discount').value = totalDiscount.toFixed(2);
    document.getElementById('net_receivable').value = netReceivable.toFixed(2);
}

function bindRowEvents(row) {
    const serviceSelect = row.querySelector('.service-id');
    const unitsInput = row.querySelector('.units');
    const grossInput = row.querySelector('.gross');
    const discountInput = row.querySelector('.discount-percent');
    const amountInput = row.querySelector('.amount');
    const removeBtn = row.querySelector('.remove-row');

    function updateGrossAndAmount() {
        const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
        const gross = parseFloat(selectedOption?.dataset?.gross || 0);
        grossInput.value = gross.toFixed(2);
        updateRowAmount();
    }

    function updateRowAmount() {
        const units = parseFloat(unitsInput.value || 0);
        const gross = parseFloat(grossInput.value || 0);
        const discountPercent = parseFloat(discountInput.value || 0);

        const rowTotal = gross * units;
        const discountAmount = rowTotal * (discountPercent / 100);
        const finalAmount = rowTotal - discountAmount;

        amountInput.value = finalAmount >= 0 ? finalAmount.toFixed(2) : '0.00';
        calculateAllTotals();
    }

    serviceSelect.addEventListener('change', updateGrossAndAmount);
    unitsInput.addEventListener('input', updateRowAmount);
    discountInput.addEventListener('input', updateRowAmount);

    removeBtn.addEventListener('click', function () {
        row.remove();
        renumberRows();
        calculateAllTotals();
    });
}

function addServiceRow(rowData = null) {
    const rowCount = servicesTableBody.querySelectorAll('tr').length + 1;

    const selectedServiceId = rowData?.service_id ?? '';
    const unitsValue = rowData?.units ?? '1';
    const grossValue = rowData?.gross ?? '0.00';
    const discountValue = rowData?.discount_percent ?? '0';
    const amountValue = rowData?.amount ?? '0.00';

    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td class="text-center sr-no fw-bold">${rowCount}</td>
        <td>
            <select class="form-select service-select service-id" name="service_id[]" required>
                ${buildServiceOptions(selectedServiceId)}
            </select>
        </td>
        <td>
            <input type="number" min="1" value="${escapeHtml(String(unitsValue))}" class="form-control units" name="units[]" required>
        </td>
        <td>
            <input type="number" step="0.01" min="0" value="${escapeHtml(String(grossValue))}" class="form-control gross readonly-box" name="gross[]" readonly>
        </td>
        <td>
            <input type="number" step="0.01" min="0" value="${escapeHtml(String(discountValue))}" class="form-control discount-percent" name="discount_percent[]">
        </td>
        <td>
            <input type="number" step="0.01" min="0" value="${escapeHtml(String(amountValue))}" class="form-control amount readonly-box amount-box" name="amount[]" readonly>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-outline-danger remove-row">Remove</button>
        </td>
    `;

    servicesTableBody.appendChild(tr);
    bindRowEvents(tr);
    renumberRows();
    calculateAllTotals();
}

function toggleTransactionField() {
    const mode = paymentMode.value;
    if (mode === 'Debit/Credit Card' || mode === 'UPI') {
        transactionFieldWrap.classList.remove('d-none');
    } else {
        transactionFieldWrap.classList.add('d-none');
        if (transactionId) {
            transactionId.value = '';
        }
    }
}

function calculateAgeFromDOB() {
    const dobValue = dobInput.value;

    if (!dobValue) {
        ageDisplay.value = '';
        ageValueInput.value = '';
        ageUnitInput.value = '';
        return;
    }

    const dob = new Date(dobValue);
    const today = new Date();

    if (dob > today) {
        ageDisplay.value = '';
        ageValueInput.value = '';
        ageUnitInput.value = '';
        return;
    }

    let years = today.getFullYear() - dob.getFullYear();
    let months = today.getMonth() - dob.getMonth();
    const days = today.getDate() - dob.getDate();

    if (days < 0) {
        months -= 1;
    }

    if (months < 0) {
        years -= 1;
        months += 12;
    }

    if (years >= 1) {
        ageDisplay.value = years + ' Yrs';
        ageValueInput.value = years;
        ageUnitInput.value = 'Yrs';
    } else {
        let totalMonths = (today.getFullYear() - dob.getFullYear()) * 12 + (today.getMonth() - dob.getMonth());

        if (today.getDate() < dob.getDate()) {
            totalMonths -= 1;
        }

        if (totalMonths < 0) {
            totalMonths = 0;
        }

        ageDisplay.value = totalMonths + ' Mo';
        ageValueInput.value = totalMonths;
        ageUnitInput.value = 'Mo';
    }
}

if (addRowBtn) {
    addRowBtn.addEventListener('click', function () {
        addServiceRow();
    });
}

if (paymentMode) {
    paymentMode.addEventListener('change', toggleTransactionField);
}

if (dobInput) {
    dobInput.addEventListener('change', calculateAgeFromDOB);
}

const invoiceForm = document.getElementById('invoiceForm');
if (invoiceForm) {
    invoiceForm.addEventListener('reset', function () {
        setTimeout(() => {
            servicesTableBody.innerHTML = '';
            addServiceRow();
            toggleTransactionField();
            calculateAgeFromDOB();
        }, 50);
    });
}

if (Array.isArray(initialRows) && initialRows.length > 0) {
    servicesTableBody.innerHTML = '';
    initialRows.forEach(row => addServiceRow(row));
} else {
    addServiceRow();
}

toggleTransactionField();
calculateAllTotals();