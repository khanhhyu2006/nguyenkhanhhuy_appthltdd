import { Slot } from 'expo-router';
import { RentalHome } from '../features/rental-home';

// Shared tenant shell owns the login state, tab bar, and tab content.
export default function RootLayout() {
  return <RentalHome><Slot /></RentalHome>;
}
