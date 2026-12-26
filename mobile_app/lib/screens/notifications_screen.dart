import '../core/abp_api.dart';
import '../core/abp_theme.dart';
import '../core/formatters.dart';
import '../core/material_compat.dart';
import '../widgets/abp_page_header.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key, required this.api});
  final AbpApi api;

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  List<Map<String, dynamic>> items = [];
  bool loading = false;
  String? error;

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
      final response = await widget.api.get('/notifications');
      if (mounted) setState(() => items = asList(response['data']));
    } catch (e) {
      if (mounted) setState(() => error = AbpApi.errorMessage(e));
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> read(Map<String, dynamic> item) async {
    if (item['read_at'] != null) return;
    try {
      await widget.api.post('/notifications/${item['id']}/read', {});
      if (mounted) {
        setState(() => item['read_at'] = DateTime.now().toIso8601String());
      }
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AbpPageHeader(
      title: 'Notifikasi',
      subtitle: 'Informasi terbaru akun Anda',
      actions: [IconButton(onPressed: load, icon: const Icon(Icons.refresh))],
    ),
    body: RefreshIndicator(
      onRefresh: load,
      child: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          if (loading) const LinearProgressIndicator(minHeight: 2),
          if (error != null) Text(error!, style: const TextStyle(color: Colors.red)),
          if (!loading && items.isEmpty)
            Container(
              padding: const EdgeInsets.all(28),
              decoration: BoxDecoration(color: Colors.white, border: Border.all(color: AbpTheme.border), borderRadius: BorderRadius.circular(18)),
              child: const Column(children: [Icon(Icons.notifications_none_rounded, size: 46, color: AbpTheme.green), SizedBox(height: 10), Text('Belum ada notifikasi', style: TextStyle(fontWeight: FontWeight.w800, color: AbpTheme.navy)), SizedBox(height: 4), Text('Informasi persetujuan dan aktivitas akan muncul di sini.', textAlign: TextAlign.center, style: TextStyle(color: AbpTheme.secondary, fontSize: 12))]),
            ),
          for (final item in items) _item(item),
        ],
      ),
    ),
  );

  Widget _item(Map<String, dynamic> item) {
    final unread = item['read_at'] == null;
    return InkWell(
      onTap: () => read(item),
      borderRadius: BorderRadius.circular(18),
      child: Container(
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(color: unread ? const Color(0xFFF0FAF7) : Colors.white, border: Border.all(color: unread ? const Color(0xFFB9E5D8) : AbpTheme.border), borderRadius: BorderRadius.circular(18)),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Container(width: 42, height: 42, decoration: BoxDecoration(color: unread ? AbpTheme.green : AbpTheme.paleGreen, borderRadius: BorderRadius.circular(14)), child: Icon(unread ? Icons.notifications_active_rounded : Icons.notifications_none_rounded, color: unread ? Colors.white : AbpTheme.green)),
          const SizedBox(width: 12),
          Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text(item['title']?.toString() ?? 'Notifikasi', style: const TextStyle(fontWeight: FontWeight.w800, color: AbpTheme.navy)), const SizedBox(height: 5), Text(item['body']?.toString() ?? '', style: const TextStyle(color: AbpTheme.secondary, fontSize: 12, height: 1.4)), if (unread) const Padding(padding: EdgeInsets.only(top: 7), child: Text('Ketuk untuk menandai sudah dibaca', style: TextStyle(color: AbpTheme.green, fontSize: 10, fontWeight: FontWeight.w700)))])),
        ]),
      ),
    );
  }
}
