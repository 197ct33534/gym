let errorCount = 0;
let firstInvalid;
function showError(input, message) {
    let error = input.nextElementSibling;
    if (!error?.matches('.field-error')) {
        error = document.createElement('span');
        error.className = 'field-error block text-sm text-red-300 mt-2';
        error.id = 'error-' + (++errorCount);
        error.setAttribute('role','alert');
        input.after(error);
    }
    error.textContent = message;
    input.setAttribute('aria-invalid','true');
    input.setAttribute('aria-errormessage', error.id);
    if (!firstInvalid) {
        firstInvalid = input;
        requestAnimationFrame(() => {
            firstInvalid.closest('details')?.setAttribute('open','');
            firstInvalid.focus();
            if (firstInvalid.closest('.set-editor')) firstInvalid.scrollIntoView({block:'center'});
            firstInvalid = null;
        });
    }
}
function clearError(input) {
    if (!input.nextElementSibling?.matches('.field-error')) return;
    input.nextElementSibling.remove();
    input.removeAttribute('aria-invalid');
    input.removeAttribute('aria-errormessage');
}

function invalidMessage(field) {
    const v = field.validity;
    if (v.patternMismatch && field.inputMode === 'decimal') return 'Nhập số với tối đa 2 chữ số sau dấu phẩy.';
    if (v.badInput) return 'Vui lòng nhập giá trị hợp lệ.';
    if (v.valueMissing) {
        if (field.type === 'checkbox') return 'Hãy đánh dấu ô xác nhận để tiếp tục.';
        if (field.type === 'file') return 'Hãy chọn tệp trước khi gửi.';
        return field.tagName === 'SELECT' ? 'Hãy chọn một mục.' : 'Vui lòng điền trường này.';
    }
    if (field.type === 'email') return 'Địa chỉ email không hợp lệ.';
    if (field.type === 'date' && v.stepMismatch && field.name === 'week_start') return 'Hãy chọn ngày thứ hai đầu tuần.';
    if (field.type === 'date') return 'Ngày nằm ngoài khoảng cho phép.';
    if (v.rangeUnderflow) return Number(field.min) > 0 && Number(field.min) < 0.01
        ? 'Vui lòng nhập số lớn hơn 0.' : 'Giá trị tối thiểu là ' + Number(field.min).toLocaleString('vi-VN') + '.';
    if (v.rangeOverflow) return 'Giá trị tối đa là ' + Number(field.max).toLocaleString('vi-VN') + '.';
    if (v.tooShort) return 'Cần ít nhất ' + field.minLength + ' ký tự.';
    if (v.stepMismatch) return field.step.includes('.') ? 'Hãy giảm số chữ số thập phân.' : 'Vui lòng nhập số nguyên.';
    return 'Vui lòng kiểm tra lại giá trị này.';
}

document.addEventListener('invalid', event => {
    event.preventDefault();
    showError(event.target, invalidMessage(event.target));
}, true);
document.addEventListener('input', event => {
    clearError(event.target);
    if (event.target.closest('#record') && ['kg','waist_cm'].includes(event.target.name)) {
        clearError(document.querySelector('#record [name=kg]'));
    }
});
document.querySelector('#record')?.addEventListener('submit', event => {
    const {kg,waist_cm} = event.target.elements;
    if (kg && waist_cm && !kg.value && !waist_cm.value) {
        event.preventDefault();
        showError(kg, 'Hãy nhập ít nhất một số đo để lưu.');
    }
});

for (const item of document.querySelectorAll('li[data-field]')) {
    const name = item.dataset.field.replace(/\.([^.]+)/g,'[$1]');
    const matches = [...document.getElementsByName(name)].filter(field => field.type !== 'hidden');
    if (matches.length !== 1) continue;
    showError(matches[0],item.textContent);
    const list = item.parentElement;
    item.remove();
    if (!list.children.length) list.remove();
}
