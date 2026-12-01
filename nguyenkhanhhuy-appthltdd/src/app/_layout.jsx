import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { AuthProvider } from '../features/auth';
import { ServiceLogoProvider } from '../features/service-logos';
import { BillProvider } from '../features/bills';
import { color } from '../features/ui';

export default function RootLayout() {
  return <AuthProvider><BillProvider><ServiceLogoProvider>
    <StatusBar style="dark" />
    <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: color.bg } }} />
  </ServiceLogoProvider></BillProvider></AuthProvider>;
}
