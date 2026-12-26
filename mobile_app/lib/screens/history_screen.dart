import 'package:intl/intl.dart';

import '../core/material_compat.dart';

import 'package:table_calendar/table_calendar.dart';

import '../core/abp_api.dart';
import '../core/abp_feedback.dart';
import '../core/abp_theme.dart';
import '../core/formatters.dart';
import '../widgets/abp_page_header.dart';

class HistoryScreen extends StatefulWidget {
  const HistoryScreen({super.key, required this.api});
  final AbpApi api;

  @override
  State<HistoryScreen> createState() => _HistoryScreenState();
}

class _HistoryScreenState extends State<HistoryScreen> {
  DateTime focused = DateTime.now();
  DateTime? selected;
  List<Map<String, dynamic>> days = [];
  bool loading = false;
  String? error;
  String range = 'month';

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    setState(() {
      loading = true;
      error = null;
    });
    try {
      final result = await widget.api.get(
        '/history',
        query: {'month': DateFormat('yyyy-MM').format(focused)},
      );
      if (mounted) setState(() => days = asList(result['days']));
    } catch (e) {
      if (mounted) setState(() => error = AbpApi.errorMessage(e));
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final anchor = selected ?? focused;
    final dayStart = DateTime(anchor.year, anchor.month, anchor.day);
    final weekStart = dayStart.subtract(Duration(days: dayStart.weekday - 1));
    final visible = days.where((item) {
      final date = DateTime.tryParse(item['date']?.toString() ?? '');
      if (date == null) return false;
      final current = DateTime(date.year, date.month, date.day);
      if (range == 'day') return current == dayStart;
      if (range == 'week') return !current.isBefore(weekStart) && current.isBefore(weekStart.add(const Duration(days: 7)));
      return true;
    }).toList();
    return Scaffold(
      appBar: AbpPageHeader(
        title: 'Riwayat kehadiran',
        subtitle: 'Lihat catatan absensi Anda',
        actions: [
          IconButton(
            onPressed: load,
            icon: const Icon(Icons.refresh),
            tooltip: 'Perbarui',
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: load,
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            if (loading) const LinearProgressIndicator(minHeight: 2),
            if (error != null)
              Text(error!, style: const TextStyle(color: Colors.red)),
            const Text(
              'Kalender kehadiran',
              style: TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.w800,
                color: AbpTheme.navy,
              ),
            ),
            const SizedBox(height: 4),
            const Text(
              'Pilih tanggal untuk melihat catatan harian.',
              style: TextStyle(color: AbpTheme.secondary, fontSize: 12),
            ),
            const SizedBox(height: 17),
            Row(children: [
              _rangeChip('day', 'Harian'),
              const SizedBox(width: 8),
              _rangeChip('week', 'Mingguan'),
              const SizedBox(width: 8),
              _rangeChip('month', 'Bulanan'),
            ]),
            const SizedBox(height: 12),
            Align(alignment: Alignment.centerRight, child: TextButton.icon(onPressed: () => _openCorrection(anchor), icon: const Icon(Icons.edit_calendar_outlined, size: 18), label: const Text('Ajukan koreksi'))),
            Container(
              decoration: BoxDecoration(
                color: Colors.white,
                border: Border.all(color: AbpTheme.border),
                borderRadius: BorderRadius.circular(18),
                boxShadow: const [
                  BoxShadow(
                    color: Color(0x0B183449),
                    blurRadius: 22,
                    offset: Offset(0, 8),
                  ),
                ],
              ),
              child: TableCalendar<Map<String, dynamic>>(
                locale: 'id_ID',
                firstDay: DateTime(2020),
                lastDay: DateTime(2100),
                focusedDay: focused,
                selectedDayPredicate: (day) =>
                    selected != null && isSameDay(day, selected),
                eventLoader: (day) => days
                    .where(
                      (item) =>
                          item['date'] == DateFormat('yyyy-MM-dd').format(day),
                    )
                    .toList(),
                onDaySelected: (day, nextFocused) => setState(() {
                  selected = isSameDay(selected, day) ? null : day;
                  focused = nextFocused;
                }),
                onPageChanged: (day) {
                  focused = day;
                  selected = null;
                  load();
                },
                calendarStyle: CalendarStyle(
                  todayDecoration: const BoxDecoration(
                    color: AbpTheme.green,
                    shape: BoxShape.circle,
                  ),
                  selectedDecoration: const BoxDecoration(
                    color: AbpTheme.navy,
                    shape: BoxShape.circle,
                  ),
                  markerDecoration: const BoxDecoration(
                    color: AbpTheme.green,
                    shape: BoxShape.circle,
                  ),
                  markersMaxCount: 1,
                ),
              ),
            ),
            const SizedBox(height: 27),
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Catatan harian',
                    style: TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w700,
                      color: AbpTheme.navy,
                    ),
                  ),
                ),
                if (selected != null)
                  TextButton(
                    onPressed: () => setState(() => selected = null),
                    child: const Text('Semua'),
                  ),
              ],
            ),
            if (visible.isEmpty)
              Container(
                padding: const EdgeInsets.all(22),
                decoration: BoxDecoration(
                  color: Colors.white,
                  border: Border.all(color: AbpTheme.border),
                  borderRadius: BorderRadius.circular(16),
                ),
                child: const Text(
                  'Belum ada catatan untuk periode ini.',
                  style: TextStyle(color: AbpTheme.secondary),
                ),
              ),
            for (final day in visible)
              Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(15),
                decoration: BoxDecoration(
                  color: Colors.white,
                  border: Border.all(color: AbpTheme.border),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 35,
                      height: 35,
                      margin: const EdgeInsets.only(right: 11),
                      decoration: BoxDecoration(
                        color: AbpTheme.paleGreen,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(
                        Icons.event_available_outlined,
                        color: AbpTheme.green,
                        size: 19,
                      ),
                    ),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            abpDate(day['date']?.toString()),
                            style: const TextStyle(fontWeight: FontWeight.w600),
                          ),
                          const SizedBox(height: 3),
                          Text(
                            '${day['schedule'] ?? ''} · '
                            '${day['check_in_at'] ?? '—'} – '
                            '${day['check_out_at'] ?? '—'}',
                            style: const TextStyle(
                              color: AbpTheme.secondary,
                              fontSize: 12,
                            ),
                          ),
                          if (day['leave_type'] != null)
                            Text(
                              day['leave_type'].toString(),
                              style: const TextStyle(
                                color: AbpTheme.secondary,
                                fontSize: 12,
                              ),
                            ),
                        ],
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 9,
                        vertical: 5,
                      ),
                      decoration: BoxDecoration(
                        color: statusColor(day['status']?.toString() ?? '')
                            .withValues(alpha: .1),
                        borderRadius: BorderRadius.circular(99),
                      ),
                      child: Text(
                        statusLabel(day['status']?.toString() ?? ''),
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: statusColor(day['status']?.toString() ?? ''),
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

  Widget _rangeChip(String value, String label) => ChoiceChip(
    label: Text(label), selected: range == value,
    onSelected: (_) => setState(() { range = value; selected = null; }),
    selectedColor: AbpTheme.green, labelStyle: TextStyle(color: range == value ? Colors.white : AbpTheme.navy, fontSize: 11, fontWeight: FontWeight.w700),
  );

  Future<void> _openCorrection(DateTime date) async {
    final checkIn = TextEditingController();
    final checkOut = TextEditingController();
    final reason = TextEditingController();
    final submitted = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Ajukan koreksi absensi'),
        content: SingleChildScrollView(child: Column(mainAxisSize: MainAxisSize.min, children: [
          Align(alignment: Alignment.centerLeft, child: Text('Tanggal: ${DateFormat('dd MMM yyyy', 'id_ID').format(date)}', style: const TextStyle(color: AbpTheme.secondary, fontSize: 12))),
          const SizedBox(height: 12),
          TextField(controller: checkIn, keyboardType: TextInputType.datetime, decoration: const InputDecoration(labelText: 'Jam masuk', hintText: 'Contoh 07:05')),
          const SizedBox(height: 10),
          TextField(controller: checkOut, keyboardType: TextInputType.datetime, decoration: const InputDecoration(labelText: 'Jam pulang', hintText: 'Contoh 17:00')),
          const SizedBox(height: 10),
          TextField(controller: reason, maxLines: 3, decoration: const InputDecoration(labelText: 'Alasan koreksi', hintText: 'Contoh lupa menekan tombol absen')),
        ])),
        actions: [TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: const Text('Batal')), FilledButton(onPressed: () async {
          if (reason.text.trim().isEmpty || (checkIn.text.trim().isEmpty && checkOut.text.trim().isEmpty)) return;
          try {
            await widget.api.post('/attendance-corrections', {'work_date': DateFormat('yyyy-MM-dd').format(date), 'check_in': checkIn.text.trim().isEmpty ? null : checkIn.text.trim(), 'check_out': checkOut.text.trim().isEmpty ? null : checkOut.text.trim(), 'reason': reason.text.trim()});
            if (dialogContext.mounted) Navigator.pop(dialogContext, true);
          } catch (e) {
            if (dialogContext.mounted) showAbpFeedback(dialogContext, AbpApi.errorMessage(e), success: false);
          }
        }, child: const Text('Kirim'))],
      ),
    );
    checkIn.dispose(); checkOut.dispose(); reason.dispose();
    if (submitted == true && mounted) showAbpFeedback(context, 'Koreksi berhasil dikirim ke admin.');
  }
}
