import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/platform_api_client.dart';
import '../../core/security/secure_token_store.dart';
import '../../domain/entities/monitoring_branch.dart';
import '../../domain/entities/monitoring_summary.dart';
import '../../domain/entities/feature_summary.dart';
import '../../domain/repositories/monitoring_repository.dart';
import 'mock_monitoring_repository.dart';

final monitoringRepositoryProvider = Provider<MonitoringRepository>((ref) {
  return PlatformMonitoringRepository(
    api: ref.watch(platformApiClientProvider),
    tokenStore: ref.watch(secureTokenStoreProvider),
  );
});

final authorizedMonitoringBranchesProvider = FutureProvider<List<MonitoringBranch>>((ref) {
  return ref.watch(monitoringRepositoryProvider).getAuthorizedBranches();
});

final selectedMonitoringBranchProvider = StateProvider<MonitoringBranch?>((ref) => null);

class PlatformMonitoringRepository implements MonitoringRepository {
  PlatformMonitoringRepository({required this.api, required this.tokenStore});

  final PlatformApiClient api;
  final SecureTokenStore tokenStore;
  final MockMonitoringRepository _mock = const MockMonitoringRepository();

  @override
  Future<void> login(String email, String password) async {
    final response = await api.dio.post<Map<String, dynamic>>(
      'v1/auth/login',
      data: {
        'email': email,
        'password': password,
        'device_name': 'MarketLens Monitoring',
      },
    );
    final token = response.data?['data']?['token'];
    if (token is! String || token.isEmpty) {
      throw const FormatException('Platform login response did not contain a token.');
    }
    await tokenStore.saveAccessToken(token);
  }

  @override
  Future<List<MonitoringBranch>> getAuthorizedBranches() async {
    final token = await tokenStore.readAccessToken();
    if (token == null || token.isEmpty) {
      throw StateError('Sign in before loading authorized branches.');
    }

    final response = await api.dio.get<Map<String, dynamic>>(
      'v1/monitoring/branches',
      options: _authorizedOptions(token),
    );
    final records = response.data?['data']?['branches'];
    if (records is! List) {
      throw const FormatException('Platform branch response is invalid.');
    }

    return records.whereType<Map<String, dynamic>>().map((record) {
      final modes = record['operating_modes'];
      return MonitoringBranch(
        businessUuid: record['business_uuid'] as String,
        businessName: record['business_name'] as String,
        branchUuid: record['branch_uuid'] as String,
        branchName: record['branch_name'] as String,
        status: record['status'] as String? ?? 'active',
        operatingModes: modes is List
            ? modes.whereType<String>().toList(growable: false)
            : const ['sales'],
      );
    }).toList(growable: false);
  }

  @override
  Future<MonitoringSummary> getDashboardSummary({MonitoringBranch? branch}) {
    return _mock.getDashboardSummary(branch: branch);
  }

  @override
  Future<FeatureSummary> getFeatureSummary(String featureId, {MonitoringBranch? branch}) {
    return _mock.getFeatureSummary(featureId, branch: branch);
  }

  Options _authorizedOptions(String token) => Options(
        headers: {'Authorization': 'Bearer $token'},
      );
}