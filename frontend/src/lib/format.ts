// ---------------------------------------------------------------------------
// Date formatting.
//
// Formatted in UTC by hand rather than via `toLocaleDateString`, so the string
// rendered on the server matches what React renders on the client and hydration
// stays clean regardless of the visitor's locale or timezone.
// ---------------------------------------------------------------------------

const MONTHS = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

export function formatDate(iso: string | null): string {
  if (!iso) return "";

  const d = new Date(iso);
  return `${d.getUTCDate()} ${MONTHS[d.getUTCMonth()]}, ${d.getUTCFullYear()}`;
}

export function formatDateTime(iso: string | null): string {
  if (!iso) return "";

  const d = new Date(iso);
  const hours = d.getUTCHours();
  const suffix = hours < 12 ? "AM" : "PM";
  const hour12 = hours % 12 === 0 ? 12 : hours % 12;
  const minutes = String(d.getUTCMinutes()).padStart(2, "0");

  return `${formatDate(iso)} ${hour12}:${minutes} ${suffix}`;
}
