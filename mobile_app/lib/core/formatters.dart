import 'package:intl/intl.dart';

import 'material_compat.dart';

String abpDate(String? raw, {String pattern = 'dd MMM yyyy'}) {
  if (raw == null || raw.isEmpty) return '—';
  final date = DateTime.tryParse(
    raw.substring(0, raw.length >= 10 ? 10 : raw.length),
  );
  return date == null ? raw : DateFormat(pattern, 'id_ID').format(date);
}

String abpTime(String? raw) {
  if (raw == null || raw.isEmpty) return '—';
  if (raw.length >= 16 && raw[10] == 'T') return raw.substring(11, 16);
  return raw.substring(0, raw.length < 5 ? raw.length : 5);
}

String statusLabel(String status) => switch (status) {
  'present' => 'Hadir',
  'late' => 'Terlambat',
  'leave' => 'Izin',
  'absent' => 'Alpha',
  'not_arrived' => 'Belum hadir',
  'pending' => 'Menunggu',
  'approved' => 'Disetujui',
  'rejected' => 'Ditolak',
  'cancelled' => 'Dibatalkan',
  _ => status,
};

Color statusColor(String status) => switch (status) {
  'present' || 'approved' => const Color(0xFF006050),
  'leave' => const Color(0xFF2563A6),
  'late' || 'pending' => const Color(0xFFB7791F),
  'absent' || 'rejected' => const Color(0xFFC53030),
  _ => const Color(0xFF718096),
};

Map<String, dynamic> asMap(dynamic value) =>
    value is Map ? Map<String, dynamic>.from(value) : <String, dynamic>{};

List<Map<String, dynamic>> asList(dynamic value) => value is List
    ? value.map((item) => asMap(item)).toList()
    : <Map<String, dynamic>>[];
