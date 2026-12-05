// Small shared button used across tenant pages.
import { Pressable, Text } from 'react-native';
import s from '../styles';

export default function Action({ disabled, label, onPress, soft }) {
  return <Pressable accessibilityRole="button" disabled={disabled} onPress={onPress} style={[s.button, soft && s.soft, disabled && { opacity: 0.5 }]}>
    <Text style={[s.buttonText, soft && s.selected]}>{label}</Text>
  </Pressable>;
}

