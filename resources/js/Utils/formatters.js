/**
 * Format currency with Indonesian Financial & Accounting Standards:
 * Positive: Rp 1.500.000
 * Negative: (Rp 1.500.000)
 * Zero: Rp 0
 */
export const formatCurrency = (val) => {
  if (val === null || val === undefined || isNaN(val)) return 'Rp 0'
  const num = Number(val)
  const formatted = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0
  }).format(Math.abs(num))

  return num < 0 ? `(${formatted})` : formatted
}

/**
 * Format date to Indonesian localized date format (e.g. 26 Jul 2026)
 */
export const formatDate = (d) =>
  d ? new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-'
