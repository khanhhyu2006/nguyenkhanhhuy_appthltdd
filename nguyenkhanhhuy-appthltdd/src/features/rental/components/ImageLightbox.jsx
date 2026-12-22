// Full-screen photo viewer modal with multi-image thumbnail strip for Pass đồ and repair photos.
import { ChevronLeft, ChevronRight, X } from 'lucide-react-native';
import { Image, Modal, Pressable, ScrollView, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { resolveAssetUrl } from '../../../api/http-client';
import s from '../styles';

export default function ImageLightbox({ images = [], index = 0, title = '', visible, onChangeIndex, onClose }) {
  if (!visible || !images.length) return null;
  const safeIndex = Math.max(0, Math.min(index, images.length - 1));
  const current = images[safeIndex];
  const uri = resolveAssetUrl(typeof current === 'string' ? current : current?.url || current?.uri);

  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onClose}>
      <SafeAreaView style={s.lightboxBackdrop}>
        <View style={s.lightboxHeader}>
          <Text numberOfLines={1} style={s.lightboxTitle}>{title || 'Hình ảnh đính kèm'}</Text>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Đóng xem ảnh"
            onPress={onClose}
            style={({ pressed }) => [s.lightboxClose, pressed && { opacity: 0.75 }]}
          >
            <X size={22} color="#FFFFFF" />
          </Pressable>
        </View>

        <View style={s.lightboxStage}>
          {uri ? (
            <Image
              source={{ uri }}
              resizeMode="contain"
              accessibilityLabel={`${title || 'Ảnh'} (${safeIndex + 1}/${images.length})`}
              style={s.lightboxImage}
            />
          ) : null}
        </View>

        {images.length > 1 ? (
          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={s.lightboxThumbStrip}
            style={{ flexGrow: 0 }}
          >
            {images.map((item, idx) => {
              const thumbUri = resolveAssetUrl(typeof item === 'string' ? item : item?.url || item?.uri);
              const selected = idx === safeIndex;
              return (
                <Pressable
                  key={item?.id ?? `lb-${idx}`}
                  accessibilityRole="button"
                  accessibilityLabel={`Chọn ảnh ${idx + 1}`}
                  accessibilityState={{ selected }}
                  onPress={() => onChangeIndex?.(idx)}
                  style={[s.lightboxThumb, selected && s.lightboxThumbActive]}
                >
                  <Image source={{ uri: thumbUri }} resizeMode="cover" style={{ width: '100%', height: '100%' }} />
                </Pressable>
              );
            })}
          </ScrollView>
        ) : null}

        <View style={s.lightboxFooter}>
          {images.length > 1 ? (
            <>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Ảnh trước"
                disabled={safeIndex === 0}
                onPress={() => onChangeIndex?.(Math.max(0, safeIndex - 1))}
                style={({ pressed }) => [
                  s.lightboxNavBtn,
                  safeIndex === 0 && { opacity: 0.35 },
                  pressed && safeIndex > 0 && { opacity: 0.75 },
                ]}
              >
                <ChevronLeft size={22} color="#FFFFFF" />
              </Pressable>
              <Text style={s.lightboxCounter}>{safeIndex + 1} / {images.length}</Text>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Ảnh tiếp theo"
                disabled={safeIndex === images.length - 1}
                onPress={() => onChangeIndex?.(Math.min(images.length - 1, safeIndex + 1))}
                style={({ pressed }) => [
                  s.lightboxNavBtn,
                  safeIndex === images.length - 1 && { opacity: 0.35 },
                  pressed && safeIndex < images.length - 1 && { opacity: 0.75 },
                ]}
              >
                <ChevronRight size={22} color="#FFFFFF" />
              </Pressable>
            </>
          ) : (
            <Text style={s.lightboxCounter}>1 / 1</Text>
          )}
        </View>
      </SafeAreaView>
    </Modal>
  );
}
