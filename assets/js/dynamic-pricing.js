function toggleModalApplyOptions(value) {
    const skuRow = document.getElementById('modal_sku_row');
    const categoryRow = document.getElementById('modal_category_row');

    if (value === 'sku') {
        skuRow.style.display = 'block';
        categoryRow.style.display = 'none';
    } else if (value === 'category') {
        skuRow.style.display = 'none';
        categoryRow.style.display = 'block';
    } else {
        skuRow.style.display = 'none';
        categoryRow.style.display = 'none';
    }
}

function toggleModalPriceFields(value) {
    const fixedRow = document.getElementById('modal_fixed_price_row');
    const percentRow = document.getElementById('modal_percentage_row');

    if (value === 'fixed') {
        fixedRow.style.display = 'block';
        percentRow.style.display = 'none';
    } else {
        fixedRow.style.display = 'none';
        percentRow.style.display = 'block';
    }
}

function toggleModalCustomDates(value) {
    const startRow = document.getElementById('modal_custom_date_row');
    const endRow = document.getElementById('modal_custom_end_date_row');

    if (value === 'custom') {
        startRow.style.display = 'block';
        endRow.style.display = 'block';
    } else {
        startRow.style.display = 'none';
        endRow.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    toggleModalApplyOptions(document.getElementById('modal_apply_to').value);
    toggleModalPriceFields(document.getElementById('modal_pricing_type').value);
    toggleModalCustomDates(document.getElementById('modal_schedule_type').value);
});
