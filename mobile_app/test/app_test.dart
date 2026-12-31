import 'package:abp_mobile/main.dart';
import 'package:abp_mobile/core/abp_api.dart';
import 'package:abp_mobile/core/app_controller.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:abp_mobile/widgets/curved_nav_bar.dart';
import 'package:abp_mobile/widgets/attendance_progress_card.dart';
import 'package:abp_mobile/widgets/office_location_card.dart';
import 'package:flutter_map/flutter_map.dart' as fm;
import 'package:flutter_test/flutter_test.dart';
import 'package:abp_mobile/core/material_compat.dart';

void main() {
  setUpAll(() => initializeDateFormatting('id_ID'));

  test(
    'session state resets the selected tab after login and logout',
    () async {
      final api = _SessionApi();
      final app = AppController(api);
      await app.restore();
      expect(app.loggedIn.value, isFalse);

      app.selectedTab.value = 2;
      await app.login('employee', 'password');
      expect(app.loggedIn.value, isTrue);
      expect(app.selectedTab.value, 0);

      app.selectedTab.value = 3;
      app.finishLogout();
      expect(app.loggedIn.value, isFalse);
      expect(app.selectedTab.value, 0);

      api.onUnauthorized?.call();
      expect(app.loggedIn.value, isFalse);
      app.onClose();
    },
  );

  testWidgets('ABP shows the branded splash before login', (tester) async {
    await tester.pumpWidget(AbpApp(api: _LoggedOutApi()));

    expect(find.text('MyABP'), findsOneWidget);
    expect(find.text('Employee Attendance Management System'), findsOneWidget);

    final image = tester.widget<Image>(find.byType(Image));
    expect(
      (image.image as AssetImage).assetName,
      'assets/branding/logo-myabp.png',
    );
    await tester.pump(const Duration(milliseconds: 450));
    expect(find.text('Masuk'), findsNothing);
    await tester.pump(const Duration(milliseconds: 500));
    await tester.pump();
    expect(find.text('Masuk'), findsOneWidget);
  });

  testWidgets('monthly progress uses recorded attendance statuses', (
    tester,
  ) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: AttendanceProgressCard(
            month: {'present': 3, 'leave': 1, 'absent': 2, 'late': 1},
          ),
        ),
      ),
    );
    await tester.pump(const Duration(milliseconds: 900));
    expect(find.text('50%'), findsOneWidget);
    expect(find.text('3 / 6'), findsOneWidget);
    expect(find.text('2 / 3'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('login requires username and password', (tester) async {
    await tester.pumpWidget(AbpApp(api: _LoggedOutApi()));
    await tester.pump(const Duration(milliseconds: 1000));
    await tester.pumpAndSettle();

    expect(find.text('Username'), findsOneWidget);
    expect(find.text('Password'), findsOneWidget);
    await tester.ensureVisible(find.text('Masuk'));
    await tester.tap(find.text('Masuk'));
    await tester.pump();
    expect(find.text('Masukkan username.'), findsOneWidget);
    expect(find.text('Masukkan password.'), findsOneWidget);
  });

  testWidgets('history calendar renders inside the employee app', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(AbpApp(api: _LoggedInApi()));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 1000));
    await tester.tap(find.text('Riwayat').last);
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 1000));

    expect(find.text('Kalender kehadiran'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('curved navigation opens attendance on a narrow phone', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(320, 720);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(AbpApp(api: _LoggedInApi()));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 1000));
    expect(find.text('Akses cepat'), findsNothing);
    expect(find.text('Absensi'), findsOneWidget);

    await tester.tap(find.text('Riwayat').last);
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 600));
    final centerButton = find.descendant(
      of: find.byType(CurvedNavBar),
      matching: find.byIcon(Icons.fingerprint_rounded),
    );
    await tester.tap(centerButton);
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 600));
    expect(find.text('Absensi hari ini'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('employee can open the add leave form from home', (tester) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(AbpApp(api: _LoggedInApi(withLeaveType: true)));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 1000));
    expect(find.text('MyABP'), findsOneWidget);

    final addLeave = find.text('Ajukan izin');
    await tester.ensureVisible(addLeave);
    await tester.pump();
    await tester.tap(addLeave);
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 600));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 600));

    expect(find.text('Form pengajuan'), findsOneWidget);
    expect(find.text('Jenis izin'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  test('Google Maps directions uses the assigned office coordinates', () {
    final uri = OfficeLocationCard.directionsUri(-7.981234, 112.621234);
    expect(uri.host, 'www.google.com');
    expect(uri.path, '/maps/dir/');
    expect(uri.queryParameters['api'], '1');
    expect(uri.queryParameters['destination'], '-7.981234,112.621234');
  });

  testWidgets('Cek lokasi opens the office location section', (tester) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(AbpApp(api: _LoggedInApi(withOffice: true)));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 1000));
    await tester.tap(find.text('Cek lokasi'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 600));

    expect(find.text('Lokasi kerja'), findsOneWidget);
    expect(
      find.descendant(
        of: find.byType(OfficeLocationCard),
        matching: find.text('Kantor Pusat'),
      ),
      findsOneWidget,
    );
    expect(find.text('Buka petunjuk arah di Google Maps'), findsOneWidget);
    expect(find.textContaining('Radius lokasi'), findsNothing);
    expect(find.textContaining('m dari lokasi absen'), findsNothing);
    expect(
      tester.getTopLeft(find.text('Lokasi kerja')).dy,
      inInclusiveRange(0, 844),
    );
    expect(find.byType(fm.FlutterMap), findsOneWidget);
    expect(find.text('© OpenStreetMap contributors'), findsOneWidget);
    expect(
      tester.getTopLeft(find.byType(fm.FlutterMap)).dy,
      inInclusiveRange(0, 844),
    );
    expect(tester.takeException(), isNull);
  });
}

class _LoggedOutApi extends AbpApi {
  @override
  Future<bool> restore() async => false;
}

class _SessionApi extends AbpApi {
  @override
  Future<bool> restore() async => false;

  @override
  Future<void> login(String username, String password) async {}
}

class _LoggedInApi extends AbpApi {
  _LoggedInApi({this.withLeaveType = false, this.withOffice = false});

  final bool withLeaveType;
  final bool withOffice;

  @override
  Future<bool> restore() async => true;

  @override
  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, dynamic>? query,
  }) async => switch (path) {
    '/dashboard' => {
      'today': {},
      'office_location': withOffice
          ? {
              'name': 'Kantor Pusat',
              'latitude': -7.981234,
              'longitude': 112.621234,
            }
          : null,
      'month': {},
      'recent': [],
    },
    '/profile' => {'name': 'Karyawan Test'},
    '/history' => {'days': []},
    '/leaves' => {
      'types': withLeaveType
          ? [
              {'id': 1, 'name': 'Cuti', 'requires_attachment': false},
            ]
          : [],
      'requests': {'data': []},
    },
    _ => {},
  };
}
