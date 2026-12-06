import React, { useEffect, useRef } from 'react';
import { Animated, StyleSheet, View } from 'react-native';

export function SkeletonCard({
  height = 84,
  borderRadius = 14,
  surface = '#202226',
  border = '#2D3036',
  style,
}: {
  height?: number;
  borderRadius?: number;
  surface?: string;
  border?: string;
  style?: any;
}) {
  const opacity = useRef(new Animated.Value(0.45)).current;

  useEffect(() => {
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(opacity, { toValue: 0.9, duration: 700, useNativeDriver: true }),
        Animated.timing(opacity, { toValue: 0.45, duration: 700, useNativeDriver: true }),
      ])
    );
    loop.start();
    return () => loop.stop();
  }, [opacity]);

  return (
    <Animated.View
      style={[
        styles.card,
        { height, borderRadius, backgroundColor: surface, borderColor: border, opacity },
        style,
      ]}
    />
  );
}

export function DashboardSkeleton({ theme }: { theme: any }) {
  return (
    <View>
      <SkeletonCard height={148} borderRadius={16} surface={theme.surface} border={theme.border} />
      <View style={styles.grid}>
        <SkeletonCard
          height={86}
          surface={theme.surface}
          border={theme.border}
          style={{ width: '47.5%' }}
        />
        <SkeletonCard
          height={86}
          surface={theme.surface}
          border={theme.border}
          style={{ width: '47.5%' }}
        />
        <SkeletonCard
          height={86}
          surface={theme.surface}
          border={theme.border}
          style={{ width: '47.5%' }}
        />
        <SkeletonCard
          height={86}
          surface={theme.surface}
          border={theme.border}
          style={{ width: '47.5%' }}
        />
      </View>
      <SkeletonCard height={110} surface={theme.surface} border={theme.border} />
    </View>
  );
}

export function ListSkeleton({ theme, count = 4 }: { theme: any; count?: number }) {
  return (
    <View>
      {Array.from({ length: count }).map((_, idx) => (
        <SkeletonCard key={idx} height={78} surface={theme.surface} border={theme.border} />
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  card: {
    borderWidth: 1,
    marginBottom: 12,
  },
  grid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 12,
    marginBottom: 6,
  },
});
