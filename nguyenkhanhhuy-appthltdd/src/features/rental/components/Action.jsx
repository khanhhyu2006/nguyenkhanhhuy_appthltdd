// Shared accessible button with consistent variants, icons, and press feedback.
import { Pressable, Text } from 'react-native';
import s from '../styles';
import { colors } from '../theme';

const variantStyles = {
  primary: { container: null, text: null, iconColor: colors.white },
  soft: { container: s.soft, text: s.selected, iconColor: colors.primary },
  outline: { container: s.outline, text: { color: colors.ink }, iconColor: colors.ink },
  amber: { container: s.amber, text: null, iconColor: colors.white },
  amberSoft: { container: s.amberSoft, text: { color: colors.amberDark }, iconColor: colors.amberDark },
  danger: { container: s.danger, text: { color: colors.danger }, iconColor: colors.danger },
};

export default function Action({
  disabled,
  label,
  onPress,
  soft,
  variant,
  size = 'md',
  icon: Icon,
  style,
  accessibilityLabel,
}) {
  const resolvedVariant = variant ?? (soft ? 'soft' : 'primary');
  const config = variantStyles[resolvedVariant] ?? variantStyles.primary;

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={accessibilityLabel || label}
      accessibilityState={{ disabled: Boolean(disabled) }}
      disabled={disabled}
      onPress={onPress}
      style={({ pressed }) => [
        s.button,
        size === 'sm' && s.buttonSmall,
        config.container,
        pressed && !disabled && { opacity: 0.84 },
        disabled && { opacity: 0.48 },
        style,
      ]}
    >
      {Icon ? <Icon size={size === 'sm' ? 16 : 18} color={config.iconColor} /> : null}
      <Text style={[s.buttonText, size === 'sm' && { fontSize: 13 }, config.text]}>{label}</Text>
    </Pressable>
  );
}
