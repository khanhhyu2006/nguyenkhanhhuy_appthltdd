// Shared expo-image-picker helpers for product and repair photo attachments.
import * as ImagePicker from 'expo-image-picker';
import { Platform } from 'react-native';

export async function pickLibraryImages({ remainingSlots, maxCount, onError }) {
  if (remainingSlots <= 0) {
    onError?.(`Bạn chỉ có thể đính kèm tối đa ${maxCount} hình ảnh.`);
    return [];
  }

  try {
    if (Platform.OS !== 'web') {
      const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (!permission.granted) {
        onError?.('Vui lòng cấp quyền truy cập thư viện ảnh để chọn hình.');
        return [];
      }
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsMultipleSelection: true,
      selectionLimit: remainingSlots,
      quality: 0.75,
    });

    if (result.canceled || !result.assets?.length) return [];

    return result.assets.slice(0, remainingSlots).map((asset) => ({
      uri: asset.uri,
      fileName: asset.fileName || null,
      mimeType: asset.mimeType || 'image/jpeg',
      file: asset.file || null,
    }));
  } catch {
    onError?.('Không thể mở thư viện ảnh trên thiết bị này.');
    return [];
  }
}

export async function captureCameraImage({ remainingSlots, maxCount, onError }) {
  if (remainingSlots <= 0) {
    onError?.(`Bạn chỉ có thể đính kèm tối đa ${maxCount} hình ảnh.`);
    return null;
  }

  try {
    const permission = await ImagePicker.requestCameraPermissionsAsync();
    if (!permission.granted) {
      onError?.('Vui lòng cấp quyền máy ảnh để chụp hình.');
      return null;
    }

    const result = await ImagePicker.launchCameraAsync({
      mediaTypes: ['images'],
      quality: 0.75,
    });

    if (result.canceled || !result.assets?.length) return null;
    const asset = result.assets[0];

    return {
      uri: asset.uri,
      fileName: asset.fileName || `camera-${Date.now()}.jpg`,
      mimeType: asset.mimeType || 'image/jpeg',
      file: asset.file || null,
    };
  } catch {
    onError?.('Không thể mở máy ảnh trên thiết bị này.');
    return null;
  }
}
