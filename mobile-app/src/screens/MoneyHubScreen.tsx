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
      <View style={[styles.header, { borderBottomColor: theme.border }]}>
        <Text style={[styles.title, { color: theme.text }]}>Money &amp; Billing</Text>
        <View style={[styles.segWrap, { backgroundColor: theme.surface, borderColor: theme.border }]}>
          {(
            [
              ['expenses', 'Cash & Expenses'],
              ['reports', 'Reports'],
              ['plans', 'Plans'],
            ] as const
          ).map(([key, label]) => {
            const active = segment === key;
            return (
              <TouchableOpacity
                key={key}
                style={[styles.segBtn, active && { backgroundColor: theme.primary }]}
                onPress={() => {
                  hapticTap();
                  setSegment(key);
                }}
              >
                <Text
                  style={{
                    color: active ? theme.primaryInk : theme.textSecondary,
                    fontWeight: '700',
                    fontSize: 12.5,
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
  header: { paddingHorizontal: 18, paddingTop: 14, paddingBottom: 12, borderBottomWidth: 1 },
  title: { fontSize: 21, fontWeight: '700', marginBottom: 12 },
  segWrap: { flexDirection: 'row', borderRadius: 12, borderWidth: 1, padding: 3 },
  segBtn: { flex: 1, paddingVertical: 9, borderRadius: 9, alignItems: 'center' },
});
