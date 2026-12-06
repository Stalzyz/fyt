import React, { useState } from 'react';
import { SafeAreaView, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { useAuth } from '../context/AuthContext';
import { hapticTap } from '../utils/whatsapp';
import { ExpensesScreen, ReportsScreen } from './modules/OwnerOpsScreens';
import { PlansScreen } from './modules/Sprint1CrudScreens';

export default function MoneyHubScreen() {
  const { theme } = useAuth();
  const [segment, setSegment] = useState<'expenses' | 'reports' | 'plans'>('expenses');

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <View style={styles.header}>
        <Text style={[styles.largeTitle, { color: theme.text }]}>Money</Text>
        {/* Native Apple iOS Segmented Control */}
        <View style={[styles.segTrack, { backgroundColor: theme.surface }]}>
          {(
            [
              ['expenses', 'Expenses'],
              ['reports', 'Reports'],
              ['plans', 'Plans'],
            ] as const
          ).map(([key, label]) => {
            const active = segment === key;
            return (
              <TouchableOpacity
                key={key}
                activeOpacity={0.8}
                style={[styles.segThumb, active && { backgroundColor: '#3A3A3C' }]}
                onPress={() => {
                  hapticTap();
                  setSegment(key);
                }}
              >
                <Text
                  style={{
                    color: active ? '#FFFFFF' : theme.textSecondary,
                    fontWeight: active ? '600' : '500',
                    fontSize: 13.5,
                  }}
                >
                  {label}
                </Text>
              </TouchableOpacity>
            );
          })}
        </View>
      </View>

      <View style={{ flex: 1 }}>
        {segment === 'expenses' ? (
          <ExpensesScreen />
        ) : segment === 'reports' ? (
          <ReportsScreen />
        ) : (
          <PlansScreen />
        )}
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  header: { paddingHorizontal: 16, paddingTop: 10, paddingBottom: 10 },
  largeTitle: { fontSize: 34, fontWeight: '700', letterSpacing: -0.6, marginBottom: 14, marginLeft: 2 },
  segTrack: { flexDirection: 'row', borderRadius: 9, padding: 2 },
  segThumb: { flex: 1, paddingVertical: 7, borderRadius: 7, alignItems: 'center' },
});
