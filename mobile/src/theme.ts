// Dark, wallet-style design tokens shared by every screen.
export const colors = {
  bg: '#070B16',
  bg2: '#0B1220',
  card: '#111A2E',
  cardHi: '#1A2540',
  border: 'rgba(255,255,255,0.07)',
  text: '#F1F5F9',
  muted: '#94A3B8',
  faint: '#64748B',
  brand: '#14B88A',
  brandHi: '#34D3A6',
  accent: '#6F5CF6',
  accentHi: '#8B7BFF',
  sky: '#38BDF8',
  amber: '#F59E0B',
  rose: '#F43F5E',
};

export const gradients = {
  hero: ['#1B1446', '#0F2A3A', '#0B1220'] as const,
  brand: ['#14B88A', '#6F5CF6'] as const,
  card: ['#16203A', '#0F1729'] as const,
  danger: ['#F43F5E', '#F59E0B'] as const,
};

export const radius = { sm: 10, md: 16, lg: 24, xl: 32 };

export const statusColor: Record<string, string> = {
  registered: colors.sky,
  classified: '#818CF8',
  referred: colors.accentHi,
  under_investigation: colors.amber,
  resolved: colors.brand,
  feedback_given: '#2DD4BF',
  closed: colors.faint,
};

export const priorityColor: Record<string, string> = {
  critical: colors.rose,
  high: '#FB923C',
  normal: colors.muted,
  low: colors.faint,
};
