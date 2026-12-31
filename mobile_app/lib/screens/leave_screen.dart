import 'package:file_picker/file_picker.dart';
import 'package:intl/intl.dart';

import '../core/material_compat.dart';

import '../core/abp_api.dart';
import '../core/abp_theme.dart';
import '../core/formatters.dart';
import '../widgets/abp_page_header.dart';

class LeaveScreen extends StatefulWidget {
  const LeaveScreen({super.key, required this.api});
  final AbpApi api;

  @override
  State<LeaveScreen> createState() => LeaveScreenState();
}

class LeaveScreenState extends State<LeaveScreen> {
  List<Map<String, dynamic>> types = [];
  List<Map<String, dynamic>> requests = [];
  bool loading = false;
  String? error;
  Future<void>? _loadFuture;

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() {
    final future = _load();
    _loadFuture = future;
    return future;
  }

  Future<void> _load() async {
    setState(() {
      loading = true;
      error = null;
    });
    try {
      final data = await widget.api.get('/leaves');
      if (mounted) {
        setState(() {
          types = asList(data['types']);
          requests = asList(asMap(data['requests'])['data']);
        });
      }
    } catch (e) {
      if (mounted) setState(() => error = AbpApi.errorMessage(e));
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> newLeave() async {
    if (_loadFuture != null) await _loadFuture;
    if (!mounted) return;
    if (types.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error ?? 'Jenis izin belum diatur oleh Super Admin.'),
        ),
      );
      return;
    }
    final submitted = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => _LeaveForm(api: widget.api, types: types),
      ),
    );
    if (submitted == true) await load();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: const AbpPageHeader(
      title: 'Pengajuan izin',
      subtitle: 'Buat dan pantau permohonan izin',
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
            'Butuh waktu istirahat?',
            style: TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.w800,
              color: AbpTheme.navy,
            ),
          ),
          const SizedBox(height: 4),
          const Text(
            'Ajukan izin dan pantau prosesnya di sini.',
            style: TextStyle(color: AbpTheme.secondary, fontSize: 12),
          ),
          const SizedBox(height: 20),
          ElevatedButton.icon(
            onPressed: loading ? null : newLeave,
            icon: const Icon(Icons.add),
            label: const Text('Tambah pengajuan izin'),
          ),
          if (!loading && error == null && types.isEmpty)
            const Padding(
              padding: EdgeInsets.only(top: 10),
              child: Text(
                'Jenis izin belum tersedia. Hubungi Super Admin.',
                style: TextStyle(color: AbpTheme.secondary, fontSize: 12),
              ),
            ),
          const SizedBox(height: 28),
          const Text(
            'Daftar pengajuan',
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w700,
              color: AbpTheme.navy,
            ),
          ),
          if (requests.isEmpty)
            Container(
              margin: const EdgeInsets.only(top: 13),
              padding: const EdgeInsets.all(22),
              decoration: BoxDecoration(
                color: Colors.white,
                border: Border.all(color: AbpTheme.border),
                borderRadius: BorderRadius.circular(16),
              ),
              child: const Text(
                'Belum ada pengajuan izin.',
                style: TextStyle(color: AbpTheme.secondary),
              ),
            ),
          for (final item in requests)
            Container(
              margin: const EdgeInsets.only(top: 11),
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                border: Border.all(color: AbpTheme.border),
                borderRadius: BorderRadius.circular(15),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          item['type']?.toString() ?? 'Izin',
                          style: const TextStyle(
                            fontWeight: FontWeight.w800,
                            color: AbpTheme.navy,
                          ),
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 9,
                          vertical: 5,
                        ),
                        decoration: BoxDecoration(
                          color: statusColor(
                            item['status']?.toString() ?? '',
                          ).withValues(alpha: .1),
                          borderRadius: BorderRadius.circular(99),
                        ),
                        child: Text(
                          statusLabel(item['status']?.toString() ?? ''),
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: statusColor(
                              item['status']?.toString() ?? '',
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Text(
                    item['starts_on'] == item['ends_on']
                        ? abpDate(item['starts_on']?.toString())
                        : '${abpDate(item['starts_on']?.toString())} – '
                              '${abpDate(item['ends_on']?.toString())}',
                    style: const TextStyle(color: AbpTheme.secondary),
                  ),
                  const SizedBox(height: 4),
                  Text(item['reason']?.toString() ?? ''),
                  if (item['rejection_reason'] != null) ...[
                    const SizedBox(height: 6),
                    Text(
                      'Alasan penolakan: ${item['rejection_reason']}',
                      style: const TextStyle(color: Color(0xFFC53030)),
                    ),
                  ],
                  if (item['cancellation_reason'] != null) ...[
                    const SizedBox(height: 6),
                    Text(
                      'Alasan pembatalan: ${item['cancellation_reason']}',
                      style: const TextStyle(color: AbpTheme.secondary),
                    ),
                  ],
                ],
              ),
            ),
        ],
      ),
    ),
  );
}

class _LeaveForm extends StatefulWidget {
  const _LeaveForm({required this.api, required this.types});
  final AbpApi api;
  final List<Map<String, dynamic>> types;

  @override
  State<_LeaveForm> createState() => _LeaveFormState();
}

class _LeaveFormState extends State<_LeaveForm> {
  final formKey = GlobalKey<FormState>();
  final reason = TextEditingController();
  int? typeId;
  DateTimeRange? range;
  bool oneDay = true;
  PlatformFile? attachment;
  bool busy = false;
  String? error;

  @override
  void dispose() {
    reason.dispose();
    super.dispose();
  }

  Future<void> chooseDate() async {
    final now = DateTime.now();
    final firstDate = now.subtract(const Duration(days: 365));
    final lastDate = now.add(const Duration(days: 730));
    if (oneDay) {
      final value = await showDatePicker(
        context: context,
        firstDate: firstDate,
        lastDate: lastDate,
        initialDate: range?.start ?? now,
      );
      if (value != null) {
        setState(() => range = DateTimeRange(start: value, end: value));
      }
    } else {
      final value = await showDateRangePicker(
        context: context,
        firstDate: firstDate,
        lastDate: lastDate,
        initialDateRange: range,
      );
      if (value != null) setState(() => range = value);
    }
  }

  Future<void> chooseFile() async {
    final file = await FilePicker.pickFile(
      type: FileType.custom,
      allowedExtensions: ['pdf', 'jpg', 'jpeg', 'png'],
    );
    if (file != null) setState(() => attachment = file);
  }

  Future<void> submit() async {
    if (!formKey.currentState!.validate()) return;
    if (range == null) {
      setState(() => error = 'Pilih tanggal izin.');
      return;
    }
    final type = widget.types.firstWhere((item) => item['id'] == typeId);
    if (type['requires_attachment'] == true && attachment == null) {
      setState(() => error = 'Jenis izin ini memerlukan lampiran.');
      return;
    }
    setState(() {
      busy = true;
      error = null;
    });
    try {
      await widget.api.submitLeave({
        'leave_type_id': typeId,
        'starts_on': DateFormat('yyyy-MM-dd').format(range!.start),
        'ends_on': DateFormat('yyyy-MM-dd').format(range!.end),
        'reason': reason.text.trim(),
      }, attachment: attachment);
      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) setState(() => error = AbpApi.errorMessage(e));
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: const AbpPageHeader(
      title: 'Ajukan izin',
      subtitle: 'Isi rincian pengajuan',
    ),
    body: ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const Text(
          'Form pengajuan',
          style: TextStyle(
            fontSize: 22,
            fontWeight: FontWeight.w800,
            color: AbpTheme.navy,
          ),
        ),
        const SizedBox(height: 4),
        const Text(
          'Isi rincian izin dengan lengkap.',
          style: TextStyle(color: AbpTheme.secondary, fontSize: 12),
        ),
        const SizedBox(height: 17),
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            color: Colors.white,
            border: Border.all(color: AbpTheme.border),
            borderRadius: BorderRadius.circular(17),
          ),
          child: Form(
            key: formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                DropdownButtonFormField<int>(
                  decoration: const InputDecoration(labelText: 'Jenis izin'),
                  initialValue: typeId,
                  items: widget.types
                      .map(
                        (type) => DropdownMenuItem<int>(
                          value: type['id'] as int,
                          child: Text(type['name'].toString()),
                        ),
                      )
                      .toList(),
                  onChanged: (value) => setState(() => typeId = value),
                  validator: (value) =>
                      value == null ? 'Pilih jenis izin.' : null,
                ),
                const SizedBox(height: 16),
                const Text('Durasi izin'),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  children: [
                    ChoiceChip(
                      label: const Text('1 hari'),
                      selected: oneDay,
                      onSelected: (_) => setState(() {
                        oneDay = true;
                        if (range != null) {
                          range = DateTimeRange(
                            start: range!.start,
                            end: range!.start,
                          );
                        }
                      }),
                    ),
                    ChoiceChip(
                      label: const Text('Beberapa hari'),
                      selected: !oneDay,
                      onSelected: (_) => setState(() => oneDay = false),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                OutlinedButton.icon(
                  onPressed: chooseDate,
                  icon: const Icon(Icons.date_range_outlined),
                  label: Text(
                    range == null
                        ? oneDay
                              ? 'Pilih tanggal izin'
                              : 'Pilih tanggal mulai dan selesai'
                        : oneDay
                        ? abpDate(range!.start.toIso8601String())
                        : '${abpDate(range!.start.toIso8601String())} – '
                              '${abpDate(range!.end.toIso8601String())}',
                  ),
                ),
                const SizedBox(height: 16),
                TextFormField(
                  controller: reason,
                  maxLines: 4,
                  decoration: const InputDecoration(labelText: 'Keterangan'),
                  validator: (value) =>
                      value == null || value.trim().length < 10
                      ? 'Keterangan minimal 10 karakter.'
                      : null,
                ),
                const SizedBox(height: 16),
                OutlinedButton.icon(
                  onPressed: chooseFile,
                  icon: const Icon(Icons.attach_file),
                  label: Text(
                    attachment?.name ??
                        'Pilih lampiran PDF/JPG/PNG (maks. 5 MB)',
                  ),
                ),
                if (error != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Text(
                      error!,
                      style: const TextStyle(color: Colors.red),
                    ),
                  ),
                const SizedBox(height: 24),
                ElevatedButton(
                  onPressed: busy ? null : submit,
                  child: Text(busy ? 'Mengirim...' : 'Kirim pengajuan'),
                ),
              ],
            ),
          ),
        ),
      ],
    ),
  );
}
