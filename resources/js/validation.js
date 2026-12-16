function errorAnchor(input) {
    return input.type === 'checkbox' ? input.closest('label') ?? input : input;
}

let errorCount = 0;
let firstInvalid;
function showError(input, message) {
    const anchor = errorAnchor(input);
    let error = anchor.nextElementSibling;
    if (!error?.matches('.field-error')) {
        error = document.createElement('span');
        error.className = 'field-error block text-sm text-red-300 mt-2';
        error.id = 'error-' + (++errorCount);
        error.setAttribute('role','alert');
        anchor.after(error);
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
    const error = errorAnchor(input).nextElementSibling;
    if (!error?.matches('.field-error')) return;
    error.remove();
    input.removeAttribute('aria-invalid');
    input.removeAttribute('aria-errormessage');
}

function invalidMessage(field) {
    const v = field.validity;
    if (field.name === 'drank_at') return 'Nhập giờ từ 00:00 đến 23:59, ví dụ 15:01.';
    if (v.patternMismatch && field.inputMode === 'decimal') return 'Nhập số với tối đa 2 chữ số sau dấu phẩy.';
    if (v.badInput) return 'Vui lòng nhập giá trị hợp lệ.';
    if (v.valueMissing) {
        if (field.name === 'question') return 'Vui lòng nhập câu hỏi.';
        if (field.name === 'consent') return 'Vui lòng đồng ý trước khi gửi cho AI.';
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
    const field = event.target;
    if (field.name === 'drank_at' && /^\d{3,4}$/.test(field.value) && !event.inputType?.startsWith('delete')) {
        field.value = field.value.slice(0, 2) + ':' + field.value.slice(2);
    }
    clearError(field);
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
