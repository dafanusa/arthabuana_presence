import 'package:geolocator/geolocator.dart';

import '../core/abp_api.dart';
import '../core/abp_feedback.dart';
import '../core/abp_theme.dart';
import '../core/formatters.dart';
import '../core/location_service.dart';
import '../core/material_compat.dart';
import '../widgets/attendance_progress_card.dart';
import '../widgets/office_location_card.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({
    super.key,
    required this.api,
    required this.onOpenTab,
    required this.onAddLeave,
    required this.onOpenNotifications,
  });

  final AbpApi api;
  final ValueChanged<int> onOpenTab;
  final VoidCallback onAddLeave;
  final VoidCallback onOpenNotifications;

  @override
  State<HomeScreen> createState() => HomeScreenState();
}

class HomeScreenState extends State<HomeScreen> {
  final attendanceKey = GlobalKey();
  final statsKey = GlobalKey();
  final mapKey = GlobalKey();
  Map<String, dynamic>? dashboard;
  Map<String, dynamic>? profile;
  Position? position;
  String? gpsError;
  String? error;
  bool busy = false;

  @override
  void initState() {
    super.initState();
    refresh();
  }

  void scrollToAttendance() => _scrollTo(attendanceKey);

  void scrollToMap() {
    _scrollTo(mapKey);
    updateLocation();
  }

  void _scrollTo(GlobalKey key) {
    final target = key.currentContext;
    if (target != null) {
      Scrollable.ensureVisible(
        target,
        duration: const Duration(milliseconds: 450),
        curve: Curves.easeOutCubic,
        alignment: .08,
      );
    }
  }

  Future<void> refresh() async {
    setState(() {
      busy = true;
      error = null;
    });
    try {
      final values = await Future.wait([
        widget.api.get('/dashboard'),
        widget.api.get('/profile'),
      ]);
      if (mounted) {
        setState(() {
          dashboard = values[0];
          profile = values[1];
        });
      }
      await updateLocation();
    } catch (e) {
      if (mounted) setState(() => error = AbpApi.errorMessage(e));
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> updateLocation() async {
    try {
      final next = await AbpLocation.current();
      if (mounted) {
        setState(() {
          position = next;
          gpsError = null;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          position = null;
          gpsError = e.toString().replaceFirst('Exception: ', '');
        });
      }
    }
  }

  Future<void> attend(String kind) async {
    if (position == null) {
      await updateLocation();
      return;
    }
    setState(() => busy = true);
    try {
      final biometricVerified = await widget.api.verifyBiometricForAttendance();
      if (!biometricVerified) {
        if (mounted) showAbpFeedback(context, 'Verifikasi sidik jari dibatalkan.', success: false);
        return;
      }
      final result = await widget.api.post(
        '/attendance/$kind',
        AbpLocation.payload(position!),
      );
      if (!mounted) return;
      showAbpFeedback(context, result['message'].toString());
      await refresh();
    } catch (e) {
      if (mounted) {
        showAbpFeedback(context, AbpApi.errorMessage(e), success: false);
      }
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final today = asMap(dashboard?['today']);
    final schedule = asMap(today['schedule']);
    final todayOffices = asList(today['offices']);
    final office = _closestOffice(
      todayOffices.isNotEmpty ? todayOffices : [asMap(today['office'])],
      position,
    );
    final assignedOffice = asMap(dashboard?['office_location']);
    final assignedOffices = asList(assignedOffice['offices']);
    final mapOffice = _closestOffice(
      assignedOffices.isNotEmpty
          ? assignedOffices
          : [assignedOffice.isNotEmpty ? assignedOffice : office],
      position,
    );
    final attendance = asMap(today['attendance']);
    final month = asMap(dashboard?['month']);
    final recent = asList(dashboard?['recent']);
    final radius = (office['radius_m'] as num?)?.toDouble();
    final maxAccuracy = (office['max_accuracy_m'] as num?)?.toDouble();
    final hasCoordinates =
        office['latitude'] is num && office['longitude'] is num;
    final distance = position != null && hasCoordinates
        ? AbpLocation.distanceMeters(position!, office)
        : null;
    final inRadius =
        distance != null &&
        radius != null &&
        maxAccuracy != null &&
        distance <= radius &&
        position!.accuracy <= maxAccuracy;
    final mapRadius = (mapOffice['radius_m'] as num?)?.toDouble();
    final mapMaxAccuracy = (mapOffice['max_accuracy_m'] as num?)?.toDouble();
    final mapHasCoordinates =
        mapOffice['latitude'] is num && mapOffice['longitude'] is num;
    final mapDistance = position != null && mapHasCoordinates
        ? AbpLocation.distanceMeters(position!, mapOffice)
        : null;
    final mapInRadius =
        mapDistance != null &&
        mapRadius != null &&
        mapMaxAccuracy != null &&
        mapDistance <= mapRadius &&
        position!.accuracy <= mapMaxAccuracy;

    return Scaffold(
      backgroundColor: Colors.white,
      body: RefreshIndicator(
        onRefresh: refresh,
        child: ListView(
          padding: EdgeInsets.zero,
          children: [
            Container(
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  colors: [
                    Color(0xFF075D59),
                    AbpTheme.green,
                    Color(0xFF12987F),
                  ],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
              ),
              child: Column(
                children: [
                  _hero(today, schedule, office, attendance),
                  Container(
                    width: double.infinity,
                    decoration: const BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.vertical(
                        top: Radius.circular(30),
                      ),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(20, 26, 20, 34),
                      child: TweenAnimationBuilder<double>(
                        tween: Tween(begin: 0, end: 1),
                        duration: const Duration(milliseconds: 480),
                        curve: Curves.easeOutCubic,
                        builder: (context, value, child) => Opacity(
                          opacity: value,
                          child: Transform.translate(
                            offset: Offset(0, 12 * (1 - value)),
                            child: child,
                          ),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            if (busy)
                              const LinearProgressIndicator(minHeight: 2),
                            if (error != null)
                              Padding(
                                padding: const EdgeInsets.only(bottom: 14),
                                child: Text(
                                  error!,
                                  style: const TextStyle(color: Colors.red),
                                ),
                              ),
                            _sectionTitle(
                              'Absensi hari ini',
                              'Jadwal, lokasi, dan waktu kerja Anda',
                            ),
                            const SizedBox(height: 13),
                            KeyedSubtree(
                              key: attendanceKey,
                              child: _attendanceCard(
                                today,
                                schedule,
                                office,
                                attendance,
                                distance,
                                inRadius,
                                radius,
                              ),
                            ),
                            const SizedBox(height: 28),
                            KeyedSubtree(
                              key: statsKey,
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                                  _sectionTitle(
                                    'Ringkasan bulan ini',
                                    'Aktivitas kehadiran Anda',
                                  ),
                                  const SizedBox(height: 13),
                                  AttendanceProgressCard(month: month),
                                  const SizedBox(height: 13),
                                  Row(
                                    children: [
                                      _stat(
                                        'Hadir',
                                        month['present'],
                                        Icons.check_circle_outline_rounded,
                                        AbpTheme.green,
                                        AbpTheme.paleGreen,
                                      ),
                                      const SizedBox(width: 10),
                                      _stat(
                                        'Izin',
                                        month['leave'],
                                        Icons.description_outlined,
                                        const Color(0xFF3267A7),
                                        const Color(0xFFEAF2FF),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 10),
                                  Row(
                                    children: [
                                      _stat(
                                        'Alpha',
                                        month['absent'],
                                        Icons.cancel_outlined,
                                        const Color(0xFFB94B45),
                                        const Color(0xFFFCEBEA),
                                      ),
                                      const SizedBox(width: 10),
                                      _stat(
                                        'Terlambat',
                                        month['late'],
                                        Icons.schedule_rounded,
                                        const Color(0xFFAA651A),
                                        const Color(0xFFFFF2DF),
                                      ),
                                    ],
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(height: 28),
                            Row(
                              children: [
                                Expanded(
                                  child: _sectionTitle(
                                    'Riwayat terbaru',
                                    'Catatan absensi terakhir',
                                  ),
                                ),
                                TextButton(
                                  onPressed: () => widget.onOpenTab(1),
                                  child: const Text('Lihat semua'),
                                ),
                              ],
                            ),
                            const SizedBox(height: 12),
                            Container(
                              decoration: _cardDecoration(),
                              child: recent.isEmpty
                                  ? const Padding(
                                      padding: EdgeInsets.all(20),
                                      child: Text(
                                        'Belum ada catatan kehadiran.',
                                        style: TextStyle(
                                          color: AbpTheme.secondary,
                                        ),
                                      ),
                                    )
                                  : Column(
                                      children: [
                                        for (
                                          var i = 0;
                                          i < recent.length;
                                          i++
                                        ) ...[
                                          if (i > 0)
                                            const Divider(
                                              height: 1,
                                              indent: 18,
                                              endIndent: 18,
                                            ),
                                          _recentRow(recent[i]),
                                        ],
                                      ],
                                    ),
                            ),
                            const SizedBox(height: 28),
                            KeyedSubtree(
                              key: mapKey,
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                                  _sectionTitle(
                                    'Lokasi kerja',
                                    'Titik lokasi absen dari penugasan kerja Anda',
                                  ),
                                  const SizedBox(height: 13),
                                  OfficeLocationCard(
                                    office: mapOffice,
                                    position: position,
                                    distance: mapDistance,
                                    radius: mapRadius,
                                    inRadius: mapInRadius,
                                    gpsError: gpsError,
                                    onRefreshLocation: updateLocation,
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Map<String, dynamic> _closestOffice(
    List<Map<String, dynamic>> offices,
    Position? currentPosition,
  ) {
    final valid = offices.where((item) {
      return item['latitude'] is num && item['longitude'] is num;
    }).toList();
    if (valid.isEmpty || currentPosition == null) {
      return valid.isEmpty ? <String, dynamic>{} : valid.first;
    }
    return valid.reduce((closest, candidate) {
      final closestDistance = AbpLocation.distanceMeters(
        currentPosition,
        closest,
      );
      final candidateDistance = AbpLocation.distanceMeters(
        currentPosition,
        candidate,
      );
      return candidateDistance < closestDistance ? candidate : closest;
    });
  }

  Widget _hero(
    Map<String, dynamic> today,
    Map<String, dynamic> schedule,
    Map<String, dynamic> office,
    Map<String, dynamic> attendance,
  ) {
    final photo = widget.api.photoUrl(profile);
    final checkedIn = attendance['check_in_at'] != null;
    final checkedOut = attendance['check_out_at'] != null;
    final status = checkedOut
        ? 'Selesai'
        : checkedIn
        ? 'Sedang bekerja'
        : schedule.isEmpty
        ? 'Belum dijadwalkan'
        : 'Siap absen';
    return SafeArea(
      bottom: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 25),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Container(
                  width: 42,
                  height: 42,
                  padding: const EdgeInsets.all(5),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Image.asset(
                    'assets/branding/logo-myabp.png',
                    fit: BoxFit.contain,
                  ),
                ),
                const SizedBox(width: 11),
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'MyABP',
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      Text(
                        'Beranda karyawan · akses kehadiran',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          color: Color(0xFFD3EDE5),
                          fontSize: 10,
                        ),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  onPressed: widget.onOpenNotifications,
                  tooltip: 'Notifikasi',
                  color: Colors.white,
                  icon: const Icon(Icons.notifications_none_rounded),
                ),
                IconButton(
                  onPressed: busy ? null : refresh,
                  tooltip: 'Perbarui',
                  color: Colors.white,
                  icon: const Icon(Icons.refresh_rounded),
                ),
              ],
            ),
            const SizedBox(height: 19),
            Row(
              children: [
                CircleAvatar(
                  radius: 32,
                  backgroundColor: Colors.white,
                  child: CircleAvatar(
                    radius: 29,
                    backgroundColor: const Color(0xFFDCEFE9),
                    backgroundImage: photo != null ? NetworkImage(photo) : null,
                    child: photo == null
                        ? const Icon(
                            Icons.person_rounded,
                            color: AbpTheme.green,
                            size: 30,
                          )
                        : null,
                  ),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Selamat bekerja,',
                        style: TextStyle(
                          color: Color(0xFFCAEBE3),
                          fontSize: 12,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        profile?['name']?.toString() ?? 'Karyawan',
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 20,
                          height: 1.1,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        profile?['employee_code']?.toString() ?? 'ID karyawan',
                        style: const TextStyle(
                          color: Color(0xFFDBF0EA),
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),
            Container(
              padding: const EdgeInsets.all(17),
              decoration: BoxDecoration(
                color: const Color(0x30FFFFFF),
                border: Border.all(color: const Color(0x55FFFFFF)),
                borderRadius: BorderRadius.circular(20),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Expanded(
                        child: Text(
                          'Informasi kerja',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 16,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 5,
                        ),
                        decoration: BoxDecoration(
                          color: const Color(0xFFD9F6E7),
                          borderRadius: BorderRadius.circular(99),
                        ),
                        child: Text(
                          status,
                          style: const TextStyle(
                            color: AbpTheme.green,
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const Divider(height: 23, color: Color(0x55FFFFFF)),
                  Row(
                    children: [
                      _heroDetail(
                        'Lokasi Kerja',
                        profile?['department']?.toString() ?? '—',
                      ),
                      const SizedBox(width: 12),
                      _heroDetail(
                        'Lokasi Absen',
                        office['name']?.toString() ??
                            profile?['office']?.toString() ??
                            '—',
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Text(
                    'Jadwal: ${schedule['name'] ?? 'Belum tersedia'}',
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const SizedBox(height: 5),
                  Text(
                    abpDate(
                      today['server_time']?.toString(),
                      pattern: 'EEEE, dd MMMM yyyy',
                    ),
                    style: const TextStyle(
                      color: Color(0xFFE1F2ED),
                      fontSize: 11,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),
            Container(
              padding: const EdgeInsets.fromLTRB(13, 17, 13, 13),
              decoration: BoxDecoration(
                color: const Color(0xFFF0F7F3),
                borderRadius: BorderRadius.circular(23),
                boxShadow: const [
                  BoxShadow(
                    color: Color(0x17062028),
                    blurRadius: 22,
                    offset: Offset(0, 10),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  GridView.count(
                    crossAxisCount: 4,
                    mainAxisExtent: 96,
                    mainAxisSpacing: 10,
                    crossAxisSpacing: 3,
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    children: [
                      _quickAction(
                        Icons.fingerprint_rounded,
                        'Absensi',
                        scrollToAttendance,
                      ),
                      _quickAction(
                        Icons.calendar_month_rounded,
                        'Riwayat',
                        () => widget.onOpenTab(1),
                      ),
                      _quickAction(
                        Icons.edit_calendar_rounded,
                        'Ajukan izin',
                        widget.onAddLeave,
                      ),
                      _quickAction(
                        Icons.person_rounded,
                        'Profil',
                        () => widget.onOpenTab(3),
                      ),
                      _quickAction(
                        Icons.schedule_rounded,
                        'Jadwal',
                        scrollToAttendance,
                      ),
                      _quickAction(
                        Icons.my_location_rounded,
                        'Cek lokasi',
                        scrollToMap,
                      ),
                      _quickAction(
                        Icons.insights_rounded,
                        'Ringkasan',
                        () => _scrollTo(statsKey),
                      ),
                      _quickAction(Icons.refresh_rounded, 'Segarkan', refresh),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _heroDetail(String label, String value) => Expanded(
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(color: Color(0xFFCEEBE3), fontSize: 11),
        ),
        const SizedBox(height: 4),
        Text(
          value,
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(
            color: Colors.white,
            fontSize: 13,
            fontWeight: FontWeight.w800,
          ),
        ),
      ],
    ),
  );

  Widget _quickAction(IconData icon, String label, VoidCallback onTap) =>
      Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(13),
          child: Column(
            children: [
              Container(
                width: 49,
                height: 49,
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  boxShadow: const [
                    BoxShadow(
                      color: Color(0x120B3D42),
                      blurRadius: 10,
                      offset: Offset(0, 4),
                    ),
                  ],
                ),
                child: Icon(icon, color: AbpTheme.green, size: 24),
              ),
              const SizedBox(height: 7),
              Text(
                label,
                textAlign: TextAlign.center,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  color: AbpTheme.navy,
                  fontSize: 10.5,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ],
          ),
        ),
      );

  Widget _attendanceCard(
    Map<String, dynamic> today,
    Map<String, dynamic> schedule,
    Map<String, dynamic> office,
    Map<String, dynamic> attendance,
    double? distance,
    bool inRadius,
    double? radius,
  ) => Container(
    decoration: _cardDecoration(),
    padding: const EdgeInsets.all(18),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: AbpTheme.paleGreen,
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Icon(
                Icons.work_outline_rounded,
                color: AbpTheme.green,
                size: 22,
              ),
            ),
            const SizedBox(width: 11),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    schedule['name']?.toString() ?? 'Tidak ada jadwal aktif',
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                      color: AbpTheme.navy,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    schedule.isEmpty
                        ? 'Jadwal belum tersedia'
                        : '${abpTime(schedule['starts_at']?.toString())} – '
                              '${abpTime(schedule['ends_at']?.toString())} · '
                              '${office['name'] ?? ''}',
                    style: const TextStyle(
                      fontSize: 12,
                      color: AbpTheme.secondary,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
        const SizedBox(height: 20),
        Row(
          children: [
            _time('MASUK', attendance['check_in_at']?.toString()),
            Container(width: 1, height: 44, color: AbpTheme.border),
            _time('PULANG', attendance['check_out_at']?.toString()),
          ],
        ),
        const SizedBox(height: 18),
        Container(
          padding: const EdgeInsets.all(11),
          decoration: BoxDecoration(
            color: inRadius ? AbpTheme.paleGreen : const Color(0xFFF5F7F8),
            borderRadius: BorderRadius.circular(11),
          ),
          child: Row(
            children: [
              Icon(
                Icons.location_on_outlined,
                size: 20,
                color: inRadius ? AbpTheme.green : AbpTheme.secondary,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  gpsError ??
                      (distance == null
                          ? 'Lokasi belum tersedia'
                          : '${distance.round()} m dari lokasi absen · radius ${radius?.round() ?? 0} m'
                                '${inRadius ? ' · Dalam radius' : ' · Di luar radius / akurasi rendah'}'),
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: inRadius ? AbpTheme.green : AbpTheme.text,
                  ),
                ),
              ),
              IconButton(
                onPressed: busy ? null : updateLocation,
                tooltip: 'Perbarui GPS',
                icon: const Icon(Icons.my_location, size: 20),
              ),
            ],
          ),
        ),
        if (position != null)
          Padding(
            padding: const EdgeInsets.only(top: 7, left: 3),
            child: Text(
              'Akurasi GPS ${position!.accuracy.round()} m',
              style: const TextStyle(fontSize: 11, color: AbpTheme.secondary),
            ),
          ),
        const SizedBox(height: 17),
        ElevatedButton.icon(
          onPressed: !busy && inRadius && today['can_check_in'] == true
              ? () => attend('check-in')
              : null,
          icon: const Icon(Icons.login_rounded, size: 19),
          label: const Text('Absensi masuk'),
        ),
        const SizedBox(height: 9),
        OutlinedButton.icon(
          onPressed: !busy && inRadius && today['can_check_out'] == true
              ? () => attend('check-out')
              : null,
          icon: const Icon(Icons.logout_rounded, size: 19),
          label: const Text('Absensi pulang'),
        ),
        if (schedule.isNotEmpty &&
            today['can_check_in'] != true &&
            today['can_check_out'] != true)
          const Padding(
            padding: EdgeInsets.only(top: 9),
            child: Text(
              'Tombol tersedia sesuai jadwal waktu server.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 11, color: AbpTheme.secondary),
            ),
          ),
      ],
    ),
  );

  Widget _time(String label, String? value) => Expanded(
    child: Padding(
      padding: const EdgeInsets.only(left: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(
              color: AbpTheme.secondary,
              fontSize: 10,
              fontWeight: FontWeight.w800,
              letterSpacing: 1,
            ),
          ),
          const SizedBox(height: 5),
          Text(
            abpTime(value),
            style: const TextStyle(
              fontSize: 23,
              fontWeight: FontWeight.w800,
              color: AbpTheme.navy,
            ),
          ),
        ],
      ),
    ),
  );

  Widget _stat(
    String label,
    dynamic number,
    IconData icon,
    Color color,
    Color background,
  ) => Expanded(
    child: Container(
      padding: const EdgeInsets.all(15),
      decoration: _cardDecoration(),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(9),
            decoration: BoxDecoration(
              color: background,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, color: color, size: 20),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '${number ?? 0}',
                  style: TextStyle(
                    fontSize: 21,
                    fontWeight: FontWeight.w800,
                    color: color,
                  ),
                ),
                Text(
                  label,
                  style: const TextStyle(
                    fontSize: 11,
                    color: AbpTheme.secondary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    ),
  );

  Widget _recentRow(Map<String, dynamic> record) {
    final late = record['is_late'] == true;
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 17, vertical: 13),
      child: Row(
        children: [
          Container(
            width: 37,
            height: 37,
            decoration: BoxDecoration(
              color: late ? const Color(0xFFFFF2DF) : AbpTheme.paleGreen,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(
              late ? Icons.schedule : Icons.check_rounded,
              size: 19,
              color: late ? const Color(0xFFAA651A) : AbpTheme.green,
            ),
          ),
          const SizedBox(width: 11),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  abpDate(record['work_date']?.toString()),
                  style: const TextStyle(
                    fontWeight: FontWeight.w700,
                    color: AbpTheme.navy,
                  ),
                ),
                Text(
                  '${abpTime(record['check_in_at']?.toString())} – '
                  '${abpTime(record['check_out_at']?.toString())}',
                  style: const TextStyle(
                    fontSize: 12,
                    color: AbpTheme.secondary,
                  ),
                ),
              ],
            ),
          ),
          Text(
            late ? 'Terlambat' : 'Hadir',
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: late ? const Color(0xFFAA651A) : AbpTheme.green,
            ),
          ),
        ],
      ),
    );
  }

  Widget _sectionTitle(String title, String subtitle) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(
        title,
        style: const TextStyle(
          fontSize: 19,
          fontWeight: FontWeight.w800,
          color: AbpTheme.navy,
        ),
      ),
      const SizedBox(height: 3),
      Text(
        subtitle,
        style: const TextStyle(fontSize: 12, color: AbpTheme.secondary),
      ),
    ],
  );

  BoxDecoration _cardDecoration() => BoxDecoration(
    color: Colors.white,
    border: Border.all(color: AbpTheme.border),
    borderRadius: BorderRadius.circular(18),
    boxShadow: const [
      BoxShadow(color: Color(0x0B183449), blurRadius: 22, offset: Offset(0, 8)),
    ],
  );
}
