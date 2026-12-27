import 'package:drift/drift.dart';

class CachedReportSummaries extends Table {
  TextColumn get id => text()();
  TextColumn get businessId => text()();
  TextColumn get branchId => text()();
  TextColumn get payloadJson => text()();
  DateTimeColumn get lastSuccessfulSyncAt => dateTime()();
  DateTimeColumn get cachedAt => dateTime()();

  @override
  Set<Column> get primaryKey => {id};
}

class MonitoringCacheDatabaseShell {
  const MonitoringCacheDatabaseShell();

  bool get readOnlyRecords => true;
  bool get storesSummariesOnly => true;
}
