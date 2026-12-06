import React, { useCallback, useState } from 'react';
import {
  RefreshControl,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { Ionicons } from '@expo/vector-icons';
import { apiRequest } from '../api/client';
import { ListSkeleton } from '../components/SkeletonCard';
import { ActionEmptyState, formatHumanDate } from '../components/UiPrimitives';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';
import { hapticSuccess, hapticTap } from '../utils/whatsapp';

function iconForCategory(category?: string): keyof typeof Ionicons.glyphMap {
  switch (category) {
    case 'lead':
      return 'funnel-outline';
    case 'payment':
      return 'receipt-outline';
    case 'renewal':
      return 'ribbon-outline';
    case 'workout':
      return 'barbell-outline';
    case 'diet':
      return 'nutrition-outline';
    case 'checkin':
      return 'checkmark-circle-outline';
    case 'notice':
      return 'megaphone-outline';
    case 'summary':
      return 'bar-chart-outline';
    default:
      return 'notifications-outline';
  }
}

export default function NotificationsScreen() {
  const { theme } = useAuth();
  const { showToast } = useToast();
  const navigation = useNavigation<any>();
  const [items, setItems] = useState<any[]>([]);
  const [unread, setUnread] = useState(0);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/notifications');
      setItems(res.notifications || []);
      setUnread(res.unread_count ?? 0);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      load();
    }, [load])
  );

  const handleMarkAllRead = async () => {
    hapticTap();
    try {
      await apiRequest('/notifications/read-all', { method: 'POST' });
      await hapticSuccess();
      setItems((prev) => prev.map((n) => ({ ...n, read_at: n.read_at || new Date().toISOString() })));
      setUnread(0);
      showToast('All caught up!');
    } catch {
      // ignore
    }
  };

  const handleTap = async (n: any) => {
    hapticTap();
    if (!n.read_at) {
      setItems((prev) =>
        prev.map((row) => (row.id === n.id ? { ...row, read_at: new Date().toISOString() } : row))
      );
      setUnread((c) => Math.max(0, c - 1));
      apiRequest(`/notifications/${n.id}/read`, { method: 'POST' }).catch(() => {});
    }

    const screen = n?.data?.screen;
    if (screen === 'MemberDetail' && n?.data?.memberId) {
      navigation.navigate('MemberDetail', { memberId: n.data.memberId });
    } else if (screen === 'Records') {
      navigation.navigate('MainTabs', {
        screen: 'Records',
        params: n?.data?.initialTab ? { initialTab: n.data.initialTab } : undefined,
      });
    } else if (screen && screen !== 'Home') {
      navigation.navigate(screen);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      {unread > 0 ? (
        <View style={[styles.topStrip, { borderBottomColor: theme.border }]}>
          <Text style={{ color: theme.textSecondary, fontSize: 13 }}>
            {unread} unread notification{unread === 1 ? '' : 's'}
          </Text>
          <TouchableOpacity onPress={handleMarkAllRead}>
            <Text style={{ color: theme.primary, fontSize: 13.5, fontWeight: '600' }}>Mark all read</Text>
          </TouchableOpacity>
        </View>
      ) : null}

      <ScrollView
        contentContainerStyle={styles.scroll}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => {
              setRefreshing(true);
              load();
            }}
            tintColor={theme.primary}
          />
        }
      >
        {loading ? (
          <ListSkeleton theme={theme} count={5} />
        ) : items.length === 0 ? (
          <ActionEmptyState
            icon="notifications-off-outline"
            title="No Notifications Yet"
            subtitle="Alerts for leads, payments, renewals, workouts, and gym notices will appear here."
            theme={theme}
          />
        ) : (
          items.map((n) => {
            const isUnread = !n.read_at;
            return (
              <TouchableOpacity
                key={n.id}
                activeOpacity={0.7}
                style={[styles.card, { backgroundColor: theme.surface }]}
                onPress={() => handleTap(n)}
              >
                <View style={[styles.iconBox, { backgroundColor: theme.surfaceElevated }]}>
                  <Ionicons name={iconForCategory(n.category)} size={18} color={theme.primary} />
                </View>
                <View style={{ flex: 1 }}>
                  <View style={styles.rowBetween}>
                    <Text style={{ color: theme.text, fontWeight: isUnread ? '700' : '500', fontSize: 15, flex: 1 }} numberOfLines={1}>
                      {n.title}
                    </Text>
                    {isUnread ? <View style={[styles.dot, { backgroundColor: theme.primary }]} /> : null}
                  </View>
                  <Text style={{ color: theme.textSecondary, fontSize: 13, lineHeight: 18, marginTop: 2 }}>
                    {n.body}
                  </Text>
                  <Text style={{ color: theme.textMuted, fontSize: 11.5, marginTop: 5 }}>
                    {formatHumanDate(n.created_at)}
                  </Text>
                </View>
              </TouchableOpacity>
            );
          })
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  topStrip: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 18,
    paddingVertical: 11,
    borderBottomWidth: StyleSheet.hairlineWidth,
  },
  scroll: { padding: 16, paddingBottom: 40 },
  card: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 12,
    borderRadius: 14,
    padding: 14,
    marginBottom: 10,
  },
  iconBox: {
    width: 36,
    height: 36,
    borderRadius: 10,
    justifyContent: 'center',
    alignItems: 'center',
    marginTop: 2,
  },
  rowBetween: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 8 },
  dot: { width: 8, height: 8, borderRadius: 4 },
});
