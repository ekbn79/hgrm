import type { Ionicons } from '@expo/vector-icons';
import { colors } from '../theme';

const STYLES: Record<string, [keyof typeof Ionicons.glyphMap, string]> = {
  referred: ['arrow-redo', colors.accentHi],
  escalated: ['trending-up', colors.amber],
  high_priority: ['flame', colors.rose],
  resolved: ['checkmark-circle', colors.brand],
  feedback_given: ['chatbubble-ellipses', '#2DD4BF'],
  reminder: ['alarm', colors.amber],
  overdue: ['time', colors.rose],
  duplicate: ['copy', colors.amber],
  new_case: ['add-circle', colors.sky],
  complainant_message: ['mail-unread', colors.sky],
  reopened: ['refresh-circle', colors.accentHi],
};

export const alertStyle = (event: string): [keyof typeof Ionicons.glyphMap, string] => STYLES[event] ?? ['notifications', colors.sky];
