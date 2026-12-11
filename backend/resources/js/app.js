import './photo-field';
import './session-guard';

// Fields marked data-digits-only (e.g. contact numbers) accept digits only:
// other typed characters are blocked, and pasted or autofilled text is reduced to its digits.
document.addEventListener('beforeinput', (event) => {
    const field = event.target;
    if (field.matches?.('input[data-digits-only]') && event.inputType === 'insertText' && /\D/.test(event.data ?? '')) {
        event.preventDefault();
    }
});

document.addEventListener('input', (event) => {
    const field = event.target;
    if (!field.matches?.('input[data-digits-only]')) return;

    const digits = field.value.replace(/\D/g, '').slice(0, field.maxLength > 0 ? field.maxLength : undefined);
    if (digits !== field.value) field.value = digits;
});

// Fields marked autocapitalize="words" (names, addresses, ...) get a capital at the start of each word when they're left.
// Saving then applies the full rules (App\Support\Capitalize).
document.addEventListener('change', (event) => {
    const field = event.target;
    if (!field.matches?.('input[autocapitalize="words"]')) return;

    field.value = field.value.replace(/(^|[^\p{L}\p{M}\p{N}'’])(\p{L})/gu, (match, before, letter) => before + letter.toUpperCase());
});

// A select with data-other-field shows the text field with that id only while "Others" is chosen.
const syncOtherField = (select) => {
    const field = document.getElementById(select.dataset.otherField);
    if (!field) return;

    const isOther = select.value === 'Others';
    field.classList.toggle('hidden', !isOther);
    field.disabled = !isOther;
    field.required = isOther;
};

document.addEventListener('change', (event) => {
    if (!event.target.matches?.('select[data-other-field]')) return;

    syncOtherField(event.target);
    if (event.target.value === 'Others') document.getElementById(event.target.dataset.otherField)?.focus();
});

// Also when the browser brings a filled-in form back (Back button).
window.addEventListener('pageshow', () => document.querySelectorAll('select[data-other-field]').forEach(syncOtherField));
