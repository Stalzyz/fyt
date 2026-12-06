import React, { createContext, useCallback, useContext, useRef, useState } from 'react';
import { Animated, SafeAreaView, StyleSheet, Text } from 'react-native';

type ToastKind = 'success' | 'error' | 'info';

interface ToastContextValue {
  showToast: (message: string, kind?: ToastKind) => void;
}

const ToastContext = createContext<ToastContextValue>({
  showToast: () => {},
});

export const ToastProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [toast, setToast] = useState<{ message: string; kind: ToastKind } | null>(null);
  const opacity = useRef(new Animated.Value(0)).current;
  const timerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const showToast = useCallback(
    (message: string, kind: ToastKind = 'success') => {
      if (timerRef.current) clearTimeout(timerRef.current);
      setToast({ message, kind });
      Animated.timing(opacity, { toValue: 1, duration: 180, useNativeDriver: true }).start();

      timerRef.current = setTimeout(() => {
        Animated.timing(opacity, { toValue: 0, duration: 220, useNativeDriver: true }).start(() => {
          setToast(null);
        });
      }, 2600);
    },
    [opacity]
  );

  const bg =
    toast?.kind === 'error'
      ? '#DC2626'
      : toast?.kind === 'info'
      ? '#F7AC2B'
      : '#16A34A';
  const textColor = toast?.kind === 'info' ? '#141517' : '#FFFFFF';

  return (
    <ToastContext.Provider value={{ showToast }}>
      {children}
      {toast ? (
        <SafeAreaView pointerEvents="none" style={styles.wrap}>
          <Animated.View style={[styles.pill, { backgroundColor: bg, opacity }]}>
            <Text style={[styles.text, { color: textColor }]} numberOfLines={2}>
              {toast.message}
            </Text>
          </Animated.View>
        </SafeAreaView>
      ) : null}
    </ToastContext.Provider>
  );
};

export function useToast() {
  return useContext(ToastContext);
}

const styles = StyleSheet.create({
  wrap: {
    position: 'absolute',
    top: 8,
    left: 16,
    right: 16,
    zIndex: 9999,
    alignItems: 'center',
  },
  pill: {
    borderRadius: 12,
    paddingHorizontal: 16,
    paddingVertical: 11,
    maxWidth: '100%',
    shadowColor: '#000',
    shadowOpacity: 0.3,
    shadowRadius: 8,
    elevation: 6,
  },
  text: {
    fontSize: 13.5,
    fontWeight: '700',
    textAlign: 'center',
  },
});
