import '../core/abp_api.dart';
import '../core/abp_theme.dart';
import '../core/material_compat.dart';

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key, required this.api});

  final AbpApi api;

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final formKey = GlobalKey<FormState>();
  final name = TextEditingController();
  final employeeCode = TextEditingController();
  final username = TextEditingController();
  final email = TextEditingController();
  final phone = TextEditingController();
  final password = TextEditingController();
  final confirmation = TextEditingController();
  bool obscurePassword = true;
  bool obscureConfirmation = true;
  bool busy = false;
  bool loadingOptions = true;
  int? departmentId;
  int? positionId;
  List<Map<String, dynamic>> departments = [];
  List<Map<String, dynamic>> positions = [];
  String? error;
  String? optionsError;

  @override
  void initState() {
    super.initState();
    loadOptions();
  }

  @override
  void dispose() {
    name.dispose();
    employeeCode.dispose();
    username.dispose();
    email.dispose();
    phone.dispose();
    password.dispose();
    confirmation.dispose();
    super.dispose();
  }

  Future<void> loadOptions() async {
    try {
      final response = await widget.api.get('/register/options');
      if (!mounted) return;
      setState(() {
        departments = _asList(response['departments']);
        positions = _asList(response['positions']);
        loadingOptions = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          loadingOptions = false;
          optionsError = AbpApi.errorMessage(e);
        });
      }
    }
  }

  List<Map<String, dynamic>> _asList(dynamic value) => value is List
      ? value.map((item) => Map<String, dynamic>.from(item as Map)).toList()
      : [];

  List<Map<String, dynamic>> get availablePositions => positions.where((item) {
    final itemDepartment = item['department_id'];
    return itemDepartment == null || itemDepartment.toString() == departmentId?.toString();
  }).toList();

  Future<void> submit() async {
    if (!formKey.currentState!.validate()) return;

    setState(() {
      busy = true;
      error = null;
    });

    try {
      final deviceToken = await widget.api.pushToken();
      await widget.api.post('/register', {
        'name': name.text.trim(),
        'employee_code': employeeCode.text.trim(),
        'department_id': departmentId,
        'position_id': positionId,
        'username': username.text.trim(),
        'email': email.text.trim(),
        'phone': phone.text.trim(),
        'password': password.text,
        'password_confirmation': confirmation.text,
        'device_token': deviceToken,
      });
      if (mounted) {
        Navigator.pop(context, 'Pendaftaran terkirim. Tunggu verifikasi admin.');
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          busy = false;
          error = AbpApi.errorMessage(e);
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text('Daftar Akun'),
      backgroundColor: AbpTheme.green,
      foregroundColor: Colors.white,
      surfaceTintColor: Colors.transparent,
    ),
    body: SafeArea(
      child: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(20, 22, 20, 32),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 520),
            child: Form(
              key: formKey,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  _intro(),
                  const SizedBox(height: 20),
                  _sectionTitle('Data diri'),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: name,
                    textCapitalization: TextCapitalization.words,
                    decoration: const InputDecoration(labelText: 'Nama lengkap', prefixIcon: Icon(Icons.badge_outlined)),
                    validator: requiredField('Nama lengkap'),
                  ),
                  const SizedBox(height: 13),
                  TextFormField(
                    controller: employeeCode,
                    decoration: const InputDecoration(labelText: 'ID karyawan', prefixIcon: Icon(Icons.perm_identity_outlined)),
                    validator: requiredField('ID karyawan'),
                  ),
                  const SizedBox(height: 13),
                  DropdownButtonFormField<int>(
                    initialValue: departmentId,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Lokasi Kerja', prefixIcon: Icon(Icons.business_outlined)),
                    hint: const Text('Pilih lokasi kerja'),
                    items: departments.map((item) => DropdownMenuItem<int>(
                      value: int.tryParse(item['id'].toString()),
                      child: Text(item['name']?.toString() ?? ''),
                    )).toList(),
                    onChanged: loadingOptions ? null : (value) => setState(() {
                      departmentId = value;
                      positionId = null;
                    }),
                    validator: (value) => value == null ? 'Lokasi kerja wajib dipilih.' : null,
                  ),
                  const SizedBox(height: 13),
                  DropdownButtonFormField<int>(
                    initialValue: positionId,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Jabatan', prefixIcon: Icon(Icons.work_outline)),
                    hint: Text(departmentId == null ? 'Pilih lokasi kerja dahulu' : 'Pilih jabatan'),
                    items: availablePositions.map((item) => DropdownMenuItem<int>(
                      value: int.tryParse(item['id'].toString()),
                      child: Text(item['name']?.toString() ?? ''),
                    )).toList(),
                    onChanged: loadingOptions || departmentId == null ? null : (value) => setState(() => positionId = value),
                    validator: (value) => value == null ? 'Jabatan wajib dipilih.' : null,
                  ),
                  if (loadingOptions) ...[
                    const SizedBox(height: 8),
                    const Text('Memuat lokasi kerja dan jabatan...', style: TextStyle(color: AbpTheme.secondary, fontSize: 12)),
                  ],
                  if (optionsError != null) ...[
                    const SizedBox(height: 8),
                    _errorBox(optionsError!),
                  ],
                  const SizedBox(height: 13),
                  TextFormField(
                    controller: email,
                    keyboardType: TextInputType.emailAddress,
                    autofillHints: const [AutofillHints.email],
                    decoration: const InputDecoration(labelText: 'Email aktif', prefixIcon: Icon(Icons.email_outlined)),
                    validator: (value) {
                      if (value == null || value.trim().isEmpty) return 'Email wajib diisi.';
                      if (!value.contains('@')) return 'Masukkan email yang valid.';
                      return null;
                    },
                  ),
                  const SizedBox(height: 13),
                  TextFormField(
                    controller: phone,
                    keyboardType: TextInputType.phone,
                    decoration: const InputDecoration(labelText: 'Nomor telepon (opsional)', prefixIcon: Icon(Icons.phone_outlined)),
                  ),
                  const SizedBox(height: 24),
                  _sectionTitle('Informasi login'),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: username,
                    autocorrect: false,
                    decoration: const InputDecoration(labelText: 'Username', prefixIcon: Icon(Icons.person_outline)),
                    validator: (value) {
                      if (value == null || value.trim().isEmpty) return 'Username wajib diisi.';
                      if (!RegExp(r'^[a-zA-Z0-9._-]{3,64}$').hasMatch(value.trim())) {
                        return 'Gunakan 3–64 karakter: huruf, angka, titik, garis bawah, atau strip.';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 13),
                  TextFormField(
                    controller: password,
                    obscureText: obscurePassword,
                    autofillHints: const [AutofillHints.newPassword],
                    decoration: InputDecoration(
                      labelText: 'Password',
                      helperText: 'Minimal 6 karakter',
                      prefixIcon: const Icon(Icons.lock_outline),
                      suffixIcon: IconButton(
                        tooltip: obscurePassword ? 'Tampilkan password' : 'Sembunyikan password',
                        onPressed: () => setState(() => obscurePassword = !obscurePassword),
                        icon: Icon(obscurePassword ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                      ),
                    ),
                    validator: (value) => value == null || value.length < 6 ? 'Password minimal 6 karakter.' : null,
                  ),
                  const SizedBox(height: 13),
                  TextFormField(
                    controller: confirmation,
                    obscureText: obscureConfirmation,
                    decoration: InputDecoration(
                      labelText: 'Konfirmasi password',
                      prefixIcon: const Icon(Icons.lock_reset_outlined),
                      suffixIcon: IconButton(
                        tooltip: obscureConfirmation ? 'Tampilkan password' : 'Sembunyikan password',
                        onPressed: () => setState(() => obscureConfirmation = !obscureConfirmation),
                        icon: Icon(obscureConfirmation ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                      ),
                    ),
                    validator: (value) => value != password.text ? 'Konfirmasi password tidak sama.' : null,
                  ),
                  if (error != null) ...[
                    const SizedBox(height: 15),
                    _errorBox(error!),
                  ],
                  const SizedBox(height: 22),
                  ElevatedButton.icon(
                    onPressed: busy ? null : submit,
                    icon: busy
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : const Icon(Icons.person_add_alt_1),
                    label: Text(busy ? 'Mengirim pendaftaran...' : 'Kirim pendaftaran'),
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Akun belum bisa digunakan sebelum diverifikasi admin.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: AbpTheme.secondary, fontSize: 12),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    ),
  );

  Widget _intro() => Container(
    padding: const EdgeInsets.all(18),
    decoration: BoxDecoration(
      gradient: const LinearGradient(colors: [AbpTheme.navy, AbpTheme.green], begin: Alignment.topLeft, end: Alignment.bottomRight),
      borderRadius: BorderRadius.circular(18),
    ),
    child: const Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text('Buat akun karyawan', style: TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.w800)),
        SizedBox(height: 7),
        Text('Isi data sesuai identitas perusahaan. Admin akan memeriksa pendaftaran Anda.', style: TextStyle(color: Color(0xFFD8EEE8), height: 1.45)),
      ],
    ),
  );

  Widget _sectionTitle(String title) => Text(title, style: const TextStyle(color: AbpTheme.navy, fontSize: 17, fontWeight: FontWeight.w800));

  Widget _errorBox(String message) => Container(
    padding: const EdgeInsets.all(12),
    decoration: BoxDecoration(color: const Color(0xFFFFEEEE), borderRadius: BorderRadius.circular(10)),
    child: Text(message, style: const TextStyle(color: Color(0xFFC53030))),
  );

  String? Function(String?) requiredField(String label) => (value) =>
      value == null || value.trim().isEmpty ? '$label wajib diisi.' : null;
}
