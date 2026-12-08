// Crisp vector QR code rendered with toqr + react-native-svg for in-app rent payment.
import { useMemo } from 'react';
import { View } from 'react-native';
import Svg, { Path, Rect } from 'react-native-svg';
import { toQR } from 'toqr';
import { colors } from '../theme';

export default function QrCodeBox({ value, size = 168 }) {
  const qr = useMemo(() => {
    if (!value) return null;
    try {
      const matrix = toQR(String(value));
      const modules = Math.round(Math.sqrt(matrix.length));
      if (!modules || modules * modules !== matrix.length) return null;
      const parts = [];
      for (let row = 0; row < modules; row += 1) {
        for (let col = 0; col < modules; col += 1) {
          if (matrix[row * modules + col]) {
            parts.push(`M${col},${row}h1v1h-1z`);
          }
        }
      }
      return { modules, path: parts.join('') };
    } catch {
      return null;
    }
  }, [value]);

  if (!qr) return null;
  const quiet = 2;
  const totalUnits = qr.modules + quiet * 2;

  return (
    <View
      accessible
      accessibilityRole="image"
      accessibilityLabel="Mã QR thanh toán tiền phòng trọ"
      style={{
        width: size,
        height: size,
        padding: 10,
        borderRadius: 16,
        backgroundColor: colors.white,
        borderWidth: 1,
        borderColor: colors.border,
        alignItems: 'center',
        justifyContent: 'center',
      }}
    >
      <Svg width="100%" height="100%" viewBox={`${-quiet} ${-quiet} ${totalUnits} ${totalUnits}`}>
        <Rect x={-quiet} y={-quiet} width={totalUnits} height={totalUnits} fill={colors.white} />
        <Path d={qr.path} fill={colors.ink} />
      </Svg>
    </View>
  );
}
