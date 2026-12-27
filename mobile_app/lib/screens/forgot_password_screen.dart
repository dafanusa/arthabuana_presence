import '../core/abp_theme.dart';
import '../core/material_compat.dart';

class ForgotPasswordScreen extends StatelessWidget {
  const ForgotPasswordScreen({super.key});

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
            child: Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: AbpTheme.paleGreen,
                borderRadius: BorderRadius.circular(20),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Icon(Icons.support_agent_outlined, color: AbpTheme.green, size: 48),
                  const SizedBox(height: 16),
                  const Text(
                    'Hubungi admin untuk reset password',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: AbpTheme.navy, fontSize: 22, fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 10),
                  const Text(
                    'Demi keamanan akun, password karyawan tidak dapat direset sendiri melalui aplikasi. Silakan hubungi admin agar password baru dibuatkan.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: AbpTheme.secondary, height: 1.5),
                  ),
                  const SizedBox(height: 22),
                  ElevatedButton.icon(
                    onPressed: () => Navigator.pop(context),
                    icon: const Icon(Icons.arrow_back),
                    label: const Text('Kembali ke login'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    ),
  );
}
