import '../core/material_compat.dart';

import '../core/abp_api.dart';
import '../core/abp_theme.dart';
import '../widgets/abp_page_header.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key, required this.api, required this.onLogout});
  final AbpApi api;
  final VoidCallback onLogout;

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  Map<String, dynamic>? profile;
  String? error;
  bool busy = false;

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    setState(() {
      busy = true;
      error = null;
    });
    try {
      final value = await widget.api.get('/profile');
      if (mounted) setState(() => profile = value);
    } catch (e) {
      if (mounted) setState(() => error = AbpApi.errorMessage(e));
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> logout() async {
    setState(() => busy = true);
    try {
      await widget.api.logout();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(AbpApi.errorMessage(e))));
      }
    } finally {
      if (mounted) widget.onLogout();
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: const AbpPageHeader(
      title: 'Profil',
      subtitle: 'Informasi akun karyawan',
    ),
    body: RefreshIndicator(
      onRefresh: load,
      child: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          if (busy) const LinearProgressIndicator(minHeight: 2),
          if (error != null)
            Text(error!, style: const TextStyle(color: Colors.red)),
          const SizedBox(height: 9),
          Container(
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [AbpTheme.navy, Color(0xFF0A7565)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Column(
              children: [
                CircleAvatar(
                  radius: 40,
                  backgroundColor: const Color(0xFFEAF0F7),
                  backgroundImage: widget.api.photoUrl(profile) != null
                      ? NetworkImage(widget.api.photoUrl(profile)!)
                      : null,
                  child: widget.api.photoUrl(profile) == null
                      ? const Icon(
                          Icons.person_outline,
                          size: 38,
                          color: AbpTheme.navy,
                        )
                      : null,
                ),
                const SizedBox(height: 13),
                Text(
                  profile?['name']?.toString() ?? '—',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 21,
                    fontWeight: FontWeight.w800,
                    color: Colors.white,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  profile?['position']?.toString() ?? 'Karyawan',
                  style: const TextStyle(
                    color: Color(0xFFD8EEE8),
                    fontSize: 12,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 26),
          const Text(
            'Informasi akun',
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w800,
              color: AbpTheme.navy,
            ),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 17, vertical: 4),
            decoration: BoxDecoration(
              color: Colors.white,
              border: Border.all(color: AbpTheme.border),
              borderRadius: BorderRadius.circular(17),
            ),
            child: Column(
              children: [
                _row('ID karyawan', profile?['employee_code']),
                _row('Username', profile?['username']),
                _row('Departemen', profile?['department']),
                _row('Jabatan', profile?['position']),
                _row('Lokasi kantor', profile?['office']),
                _row('Email', profile?['email']),
                _row('Nomor telepon', profile?['phone']),
              ],
            ),
          ),
          const SizedBox(height: 24),
          OutlinedButton.icon(
            onPressed: busy ? null : logout,
            icon: const Icon(Icons.logout),
            label: const Text('Keluar'),
          ),
        ],
      ),
    ),
  );

  Widget _row(String label, dynamic value) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 11),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 125,
          child: Text(
            label,
            style: const TextStyle(color: AbpTheme.secondary, fontSize: 12),
          ),
        ),
        Expanded(
          child: Text(
            value?.toString() ?? '—',
            style: const TextStyle(
              fontWeight: FontWeight.w600,
              color: AbpTheme.text,
            ),
          ),
        ),
      ],
    ),
  );
}
