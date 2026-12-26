import '../core/abp_api.dart';
import '../core/abp_theme.dart';
import '../core/material_compat.dart';

class ForgotPasswordScreen extends StatefulWidget {
  const ForgotPasswordScreen({super.key, required this.api});

  final AbpApi api;

  @override
  State<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends State<ForgotPasswordScreen> {
  final formKey = GlobalKey<FormState>();
  final email = TextEditingController();
  bool busy = false;
  String? error;
  String? success;

  @override
  void dispose() {
    email.dispose();
    super.dispose();
  }

  Future<void> submit() async {
    if (!formKey.currentState!.validate()) return;

    setState(() {
      busy = true;
      error = null;
      success = null;
    });

    try {
      final response = await widget.api.post('/forgot-password', {'email': email.text.trim()});
      if (mounted) {
        setState(() {
          busy = false;
          success = response['message']?.toString() ?? 'Tautan reset password telah dikirim.';
        });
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
      title: const Text('Lupa Password'),
      backgroundColor: AbpTheme.green,
      foregroundColor: Colors.white,
      surfaceTintColor: Colors.transparent,
    ),
    body: SafeArea(
      child: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 520),
            child: Form(
              key: formKey,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Container(
                    padding: const EdgeInsets.all(20),
                    decoration: BoxDecoration(
                      color: AbpTheme.paleGreen,
                      borderRadius: BorderRadius.circular(18),
                    ),
                    child: const Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(Icons.mark_email_read_outlined, color: AbpTheme.green, size: 34),
                        SizedBox(height: 12),
                        Text('Atur ulang password', style: TextStyle(color: AbpTheme.navy, fontSize: 22, fontWeight: FontWeight.w800)),
                        SizedBox(height: 7),
                        Text('Masukkan email akun yang sudah disetujui. Tautan untuk membuat password baru akan dikirim ke email Anda.', style: TextStyle(color: AbpTheme.secondary, height: 1.45)),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),
                  TextFormField(
                    controller: email,
                    keyboardType: TextInputType.emailAddress,
                    autofillHints: const [AutofillHints.email],
                    decoration: const InputDecoration(
                      labelText: 'Email akun',
                      prefixIcon: Icon(Icons.email_outlined),
                    ),
                    validator: (value) {
                      if (value == null || value.trim().isEmpty) return 'Email wajib diisi.';
                      if (!value.contains('@')) return 'Masukkan email yang valid.';
                      return null;
                    },
                  ),
                  if (error != null) ...[
                    const SizedBox(height: 15),
                    _message(error!, const Color(0xFFFFEEEE), const Color(0xFFC53030)),
                  ],
                  if (success != null) ...[
                    const SizedBox(height: 15),
                    _message(success!, AbpTheme.paleGreen, AbpTheme.green),
                  ],
                  const SizedBox(height: 20),
                  ElevatedButton.icon(
                    onPressed: busy ? null : submit,
                    icon: busy
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : const Icon(Icons.send_outlined),
                    label: Text(busy ? 'Mengirim...' : 'Kirim tautan reset'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    ),
  );

  Widget _message(String message, Color background, Color foreground) => Container(
    padding: const EdgeInsets.all(12),
    decoration: BoxDecoration(color: background, borderRadius: BorderRadius.circular(10)),
    child: Text(message, style: TextStyle(color: foreground)),
  );
}
