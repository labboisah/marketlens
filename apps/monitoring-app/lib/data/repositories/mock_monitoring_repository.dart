import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../domain/entities/feature_summary.dart';
import '../../domain/entities/monitoring_branch.dart';
import '../../domain/entities/monitoring_summary.dart';
import '../../domain/repositories/monitoring_repository.dart';

class MockMonitoringRepository implements MonitoringRepository {
  const MockMonitoringRepository();

  @override
  Future<void> login(String email, String password) async {}

  @override
  Future<List<MonitoringBranch>> getAuthorizedBranches() async => const [
        MonitoringBranch(
          businessUuid: 'demo-business',
          businessName: 'MarketLens Demo Business',
          branchUuid: 'demo-branch',
          branchName: 'Main Branch',
          status: 'active',
          operatingModes: ['sales'],
        ),
      ];

  @override
  Future<MonitoringSummary> getDashboardSummary({MonitoringBranch? branch}) async {
    final lastSync = DateTime.now().subtract(const Duration(minutes: 12));

    return MonitoringSummary(
      businessName: branch?.businessName ?? 'MarketLens Demo Business',
      branchName: branch?.branchName ?? 'Main Branch',
      lastSuccessfulSyncAt: lastSync,
      isStale: false,
      totalSalesToday: branch == null || branch.operatingModes.contains('sales') ? 128450 : 0,
      lowStockCount: 8,
      securityAlertCount: 2,
    );
  }

  @override
  Future<FeatureSummary> getFeatureSummary(String featureId, {MonitoringBranch? branch}) async {
    final labels = <String, String>{
      'sales-summary': 'Sales Summary',
      'payment-summary': 'Payment Summary',
      'production-summary': 'Production Summary',
      'services-summary': 'Services Summary',
      'expenses': 'Expenses',
      'stock-summary': 'Stock Summary',
      'low-stock-alerts': 'Low-Stock Alerts',
      'customer-debts': 'Customer Debts',
      'cashier-performance': 'Cashier Performance',
      'branch-performance': 'Branch Performance',
      'security-alerts': 'Security Alerts',
      'synchronization-status': 'Synchronization Status',
      'notifications': 'Notifications',
      'profile': 'Profile',
    };

    return FeatureSummary(
      title: labels[featureId] ?? 'Monitoring Feature',
      value: featureId == 'low-stock-alerts' ? '8' : 'Summary',
      detail: 'Mock read-only Platform summary. Production API integration is not implemented yet.',
      lastSuccessfulSyncAt: DateTime.now().subtract(const Duration(minutes: 12)),
      isStale: featureId == 'synchronization-status',
    );
  }
}
