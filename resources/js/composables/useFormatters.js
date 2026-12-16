const moneyFormatter = new Intl.NumberFormat('es-GT', {
    style: 'currency',
    currency: 'GTQ',
    minimumFractionDigits: 2,
});

const dateFormatter = new Intl.DateTimeFormat('es-GT', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
});

export function formatMoney(value) {
    return moneyFormatter.format(Number(value || 0));
}

export function formatDate(value) {
    if (!value) {
        return '—';
    }

    const dateValue = String(value).trim();
    const normalizedDate = /^\d{4}-\d{2}-\d{2}$/.test(dateValue)
        ? `${dateValue}T00:00:00`
        : dateValue.replace(' ', 'T');
    const parsedDate = new Date(normalizedDate);

    return Number.isNaN(parsedDate.valueOf()) ? dateValue : dateFormatter.format(parsedDate);
}
