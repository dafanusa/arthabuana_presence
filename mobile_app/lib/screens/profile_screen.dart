import '../core/material_compat.dart';

import 'package:file_picker/file_picker.dart';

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

  Future<void> editProfile() async {
    final name = TextEditingController(text: profile?['name']?.toString() ?? '');
    final email = TextEditingController(text: profile?['email']?.toString() ?? '');
    final phone = TextEditingController(text: profile?['phone']?.toString() ?? '');
    PlatformFile? photo;
    String? dialogError;
    bool dialogBusy = false;

    final saved = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: const Text('Edit profil'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(
                  controller: name,
                  textCapitalization: TextCapitalization.words,
                  decoration: const InputDecoration(labelText: 'Nama lengkap'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: email,
                  keyboardType: TextInputType.emailAddress,
                  decoration: const InputDecoration(labelText: 'Email'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: phone,
                  keyboardType: TextInputType.phone,
                  decoration: const InputDecoration(labelText: 'Nomor telepon'),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    const Icon(Icons.image_outlined, color: AbpTheme.secondary),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        photo?.name ?? 'Foto profil belum dipilih',
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(color: AbpTheme.secondary),
                      ),
                    ),
                    TextButton.icon(
                      onPressed: dialogBusy
                          ? null
                          : () async {
                              final result = await FilePicker.pickFiles(
                                type: FileType.image,
                              );
                              if (result.isNotEmpty) {
                                setDialogState(() => photo = result.first);
                              }
                            },
                      icon: const Icon(Icons.upload_outlined),
                      label: const Text('Pilih'),
                    ),
                  ],
                ),
                const Align(
                  alignment: Alignment.centerLeft,
                  child: Text(
                    'JPG, PNG, atau WEBP maksimal 2 MB.',
                    style: TextStyle(fontSize: 11, color: AbpTheme.secondary),
                  ),
                ),
                if (dialogError != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 10),
                    child: Text(
                      dialogError!,
                      style: const TextStyle(color: Colors.red),
                    ),
                  ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: dialogBusy ? null : () => Navigator.pop(dialogContext, false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: dialogBusy
                  ? null
                  : () async {
                      if (name.text.trim().isEmpty || email.text.trim().isEmpty) {
                        setDialogState(() => dialogError = 'Nama dan email wajib diisi.');
                        return;
                      }
                      setDialogState(() {
                        dialogBusy = true;
                        dialogError = null;
                      });
                      try {
                        await widget.api.updateProfile(
                          name: name.text,
                          email: email.text,
                          phone: phone.text,
                          photo: photo,
                        );
                        if (dialogContext.mounted) Navigator.pop(dialogContext, true);
                      } catch (e) {
                        if (dialogContext.mounted) {
                          setDialogState(() {
                            dialogBusy = false;
                            dialogError = AbpApi.errorMessage(e);
                          });
                        }
                      }
                    },
              child: Text(dialogBusy ? 'Menyimpan...' : 'Simpan'),
            ),
          ],
        ),
      ),
    );

    name.dispose();
    email.dispose();
    phone.dispose();

    if (saved == true && mounted) {
      await load();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Profil berhasil diperbarui.')),
        );
      }
    }
  }

  Future<void> changePassword() async {
    final current = TextEditingController();
    final next = TextEditingController();
    final confirmation = TextEditingController();
    String? error;
    bool dialogBusy = false;
    final changed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: const Text('Ubah password'),
          content: SingleChildScrollView(child: Column(mainAxisSize: MainAxisSize.min, children: [
            const Text('Password lama tidak dapat dilihat kembali. Buat password baru jika lupa, gunakan menu Lupa password di halaman login.'),
            const SizedBox(height: 14),
            TextField(controller: current, obscureText: true, decoration: const InputDecoration(labelText: 'Password saat ini')),
            const SizedBox(height: 10),
            TextField(controller: next, obscureText: true, decoration: const InputDecoration(labelText: 'Password baru')),
            const SizedBox(height: 10),
            TextField(controller: confirmation, obscureText: true, decoration: const InputDecoration(labelText: 'Konfirmasi password baru')),
            if (error != null) Padding(padding: const EdgeInsets.only(top: 10), child: Text(error!, style: const TextStyle(color: Colors.red))),
          ])),
          actions: [
            TextButton(onPressed: dialogBusy ? null : () => Navigator.pop(dialogContext, false), child: const Text('Batal')),
            FilledButton(onPressed: dialogBusy ? null : () async {
              if (current.text.isEmpty || next.text.length < 12 || next.text != confirmation.text) {
                setDialogState(() => error = 'Pastikan password lengkap, minimal 12 karakter, dan konfirmasi sama.');
                return;
              }
              setDialogState(() => dialogBusy = true);
              try {
                await widget.api.post('/profile/password', {
                  'current_password': current.text,
                  'password': next.text,
                  'password_confirmation': confirmation.text,
                });
                if (dialogContext.mounted) Navigator.pop(dialogContext, true);
              } catch (e) {
                if (dialogContext.mounted) setDialogState(() { dialogBusy = false; error = AbpApi.errorMessage(e); });
              }
            }, child: Text(dialogBusy ? 'Menyimpan...' : 'Simpan')),
          ],
        ),
      ),
    );
    current.dispose();
    next.dispose();
    confirmation.dispose();
    if (changed == true && mounted) {
      await widget.api.clearLocalToken();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Password berhasil diubah. Silakan login kembali.')));
        widget.onLogout();
      }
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
            onPressed: busy ? null : editProfile,
            icon: const Icon(Icons.edit_outlined),
            label: const Text('Edit profil & foto'),
          ),
          const SizedBox(height: 10),
          OutlinedButton.icon(
            onPressed: busy ? null : changePassword,
            icon: const Icon(Icons.lock_reset_outlined),
            label: const Text('Ubah password'),
          ),
          const SizedBox(height: 10),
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
