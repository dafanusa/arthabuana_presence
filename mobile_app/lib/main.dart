import 'package:intl/date_symbol_data_local.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:get/get.dart';
import 'package:flutter/services.dart';

import 'core/abp_api.dart';
import 'core/app_controller.dart';
import 'core/abp_theme.dart';
import 'core/abp_feedback.dart';
import 'core/push_notification_service.dart';
import 'core/material_compat.dart';
import 'screens/home_screen.dart';
import 'screens/history_screen.dart';
import 'screens/leave_screen.dart';
import 'screens/profile_screen.dart';
import 'screens/register_screen.dart';
import 'screens/forgot_password_screen.dart';
import 'screens/notifications_screen.dart';
import 'widgets/curved_nav_bar.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('id_ID');
  await PushNotificationService.initialize();
  runApp(const AbpApp());
}

class AbpApp extends StatefulWidget {
  const AbpApp({super.key, this.api});
  final AbpApi? api;

  @override
  State<AbpApp> createState() => _AbpAppState();
}

class _AbpAppState extends State<AbpApp> {
  late final AbpApi api = widget.api ?? AbpApi();
  late final AppController app = AppController(api);

  @override
  void initState() {
    super.initState();
    app.restore(minimumSplash: const Duration(milliseconds: 900));
  }

  @override
  void dispose() {
    app.onClose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => MaterialApp(
    title: 'MyABP',
    debugShowCheckedModeBanner: false,
    theme: AbpTheme.data,
    locale: const Locale('id', 'ID'),
    supportedLocales: const [Locale('id', 'ID')],
    localizationsDelegates: const [
      // ignore: deprecated_member_use
      GlobalMaterialLocalizations.delegate,
      GlobalWidgetsLocalizations.delegate,
      // ignore: deprecated_member_use
      GlobalCupertinoLocalizations.delegate,
    ],
    home: Obx(
      () => app.loggedIn.value == null
          ? const _SplashScreen()
          : app.loggedIn.value!
          ? _AppShell(api: api, app: app)
          : _LoginScreen(app: app),
    ),
  );
}

class _SplashScreen extends StatelessWidget {
  const _SplashScreen();

  @override
  Widget build(BuildContext context) {
    final size = MediaQuery.sizeOf(context);
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: AbpTheme.navy,
        body: Stack(
          children: [
            const Positioned.fill(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [AbpTheme.navy, Color(0xFF0A655D), AbpTheme.green],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                ),
              ),
            ),
            Align(
              alignment: const Alignment(0, -.07),
              child: Container(
                width: size.width * 1.12,
                height: size.width * 1.12,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  border: Border.all(color: const Color(0x22FFFFFF)),
                ),
              ),
            ),
            Align(
              alignment: const Alignment(0, -.07),
              child: Container(
                width: size.width * .88,
                height: size.width * .88,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  border: Border.all(color: const Color(0x36FFFFFF)),
                ),
              ),
            ),
            Positioned(
              left: size.width * .12,
              top: size.height * .13,
              child: _dot(9),
            ),
            Positioned(
              right: size.width * .15,
              top: size.height * .2,
              child: _dot(6),
            ),
            Positioned(
              left: size.width * .23,
              bottom: size.height * .17,
              child: _dot(7),
            ),
            Positioned(
              right: size.width * .13,
              bottom: size.height * .12,
              child: _dot(11),
            ),
            Center(
              child: TweenAnimationBuilder<double>(
                tween: Tween(begin: 0, end: 1),
                duration: const Duration(milliseconds: 750),
                curve: Curves.easeOutCubic,
                builder: (context, value, child) => Opacity(
                  opacity: value,
                  child: Transform.scale(
                    scale: .88 + (.12 * value),
                    child: child,
                  ),
                ),
                child: Padding(
                  padding: const EdgeInsets.all(28),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 112,
                        height: 112,
                        padding: const EdgeInsets.all(15),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(29),
                          boxShadow: const [
                            BoxShadow(
                              color: Color(0x30001C24),
                              blurRadius: 30,
                              offset: Offset(0, 14),
                            ),
                          ],
                        ),
                        child: Image.asset(
                          'assets/branding/logo-myabp.png',
                          fit: BoxFit.contain,
                        ),
                      ),
                      const SizedBox(height: 28),
                      const Text(
                                'MyABP',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 26,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      const SizedBox(height: 7),
                      const Text(
                        'Employee Attendance Management System',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          color: Color(0xFFD1EBE5),
                          fontSize: 12,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
            const SafeArea(
              child: Align(
                alignment: Alignment.bottomCenter,
                child: Padding(
                  padding: EdgeInsets.only(bottom: 35),
                  child: Text(
                    'PT ARTHA BUANA PRIMACOAL',
                    style: TextStyle(
                      color: Color(0xFFCEE8E1),
                      fontSize: 10,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 1.5,
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _dot(double diameter) => Container(
    width: diameter,
    height: diameter,
    decoration: const BoxDecoration(
      color: Color(0x99FFFFFF),
      shape: BoxShape.circle,
    ),
  );
}

class _LoginScreen extends StatefulWidget {
  const _LoginScreen({required this.app});
  final AppController app;

  @override
  State<_LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<_LoginScreen> {
  final formKey = GlobalKey<FormState>();
  final username = TextEditingController();
  final password = TextEditingController();
  bool obscure = true;
  bool busy = false;
  String? error;

  @override
  void dispose() {
    username.dispose();
    password.dispose();
    super.dispose();
  }

  Future<void> submit() async {
    if (!formKey.currentState!.validate()) return;
    setState(() {
      busy = true;
      error = null;
    });
    try {
      await widget.app.login(username.text, password.text);
    } catch (e) {
      if (mounted) setState(() => error = AbpApi.errorMessage(e));
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> openForgotPassword() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute(builder: (_) => ForgotPasswordScreen(api: widget.app.api)),
    );
  }

  Future<void> openRegister() async {
    final message = await Navigator.of(context).push<String>(
      MaterialPageRoute(builder: (_) => RegisterScreen(api: widget.app.api)),
    );
    if (message != null && mounted) {
      showAbpFeedback(context, message);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    body: Stack(
      children: [
        Container(
          height: MediaQuery.sizeOf(context).height * .42,
          decoration: const BoxDecoration(
            gradient: LinearGradient(
              colors: [AbpTheme.navy, Color(0xFF0A7565)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            borderRadius: BorderRadius.vertical(bottom: Radius.circular(34)),
          ),
        ),
        SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(24),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 430),
                child: TweenAnimationBuilder<double>(
                  tween: Tween(begin: 0, end: 1),
                  duration: const Duration(milliseconds: 500),
                  builder: (context, value, child) => Opacity(
                    opacity: value,
                    child: Transform.translate(
                      offset: Offset(0, 16 * (1 - value)),
                      child: child,
                    ),
                  ),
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
                                  'Akses karyawan',
                                  style: TextStyle(
                                    color: Color(0xFFD3EDE5),
                                    fontSize: 11,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 9),
                      const Text(
                        'Selamat datang kembali.',
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 28,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      const SizedBox(height: 24),
                      Container(
                        padding: const EdgeInsets.all(24),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(20),
                          boxShadow: const [
                            BoxShadow(
                              color: Color(0x16142B45),
                              blurRadius: 30,
                              offset: Offset(0, 12),
                            ),
                          ],
                        ),
                        child: Form(
                          key: formKey,
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              SizedBox(
                                height: 72,
                                width: double.infinity,
                                child: Image.asset(
                                  'assets/branding/logo-artha-2026.png',
                                  fit: BoxFit.contain,
                                  alignment: Alignment.centerLeft,
                                ),
                              ),
                              const SizedBox(height: 24),
                              const Text(
                                'Masuk ke akun Anda',
                                style: TextStyle(
                                  fontSize: 21,
                                  fontWeight: FontWeight.w800,
                                  color: AbpTheme.navy,
                                ),
                              ),
                              const SizedBox(height: 5),
                              const Text(
                                'Kelola kehadiran dengan mudah setiap hari.',
                                style: TextStyle(color: AbpTheme.secondary),
                              ),
                              const SizedBox(height: 28),
                              TextFormField(
                                controller: username,
                                decoration: const InputDecoration(
                                  labelText: 'Username',
                                  prefixIcon: Icon(Icons.person_outline),
                                ),
                                validator: (value) =>
                                    value == null || value.trim().isEmpty
                                    ? 'Masukkan username.'
                                    : null,
                              ),
                              const SizedBox(height: 15),
                              TextFormField(
                                controller: password,
                                obscureText: obscure,
                                decoration: InputDecoration(
                                  labelText: 'Password',
                                  prefixIcon: const Icon(Icons.lock_outline),
                                  suffixIcon: IconButton(
                                    tooltip: obscure
                                        ? 'Tampilkan password'
                                        : 'Sembunyikan password',
                                    onPressed: () =>
                                        setState(() => obscure = !obscure),
                                    icon: Icon(
                                      obscure
                                          ? Icons.visibility_outlined
                                          : Icons.visibility_off_outlined,
                                    ),
                                  ),
                                ),
                                validator: (value) =>
                                    value == null || value.isEmpty
                                    ? 'Masukkan password.'
                                    : null,
                              ),
                              if (error != null)
                                Padding(
                                  padding: const EdgeInsets.only(top: 14),
                                  child: Text(
                                    error!,
                                    style: const TextStyle(
                                      color: Color(0xFFC53030),
                                    ),
                                  ),
                                ),
                              const SizedBox(height: 24),
                              ElevatedButton(
                                onPressed: busy ? null : submit,
                                child: Text(busy ? 'Memproses...' : 'Masuk'),
                              ),
                              const SizedBox(height: 10),
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  TextButton(
                                    onPressed: busy ? null : openRegister,
                                    child: const Text('Daftar akun'),
                                  ),
                                  TextButton(
                                    onPressed: busy ? null : openForgotPassword,
                                    child: const Text('Lupa password?'),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ],
    ),
  );
}

class _AppShell extends StatefulWidget {
  const _AppShell({required this.api, required this.app});
  final AbpApi api;
  final AppController app;

  @override
  State<_AppShell> createState() => _AppShellState();
}

class _AppShellState extends State<_AppShell> {
  final homeKey = GlobalKey<HomeScreenState>();
  final leaveKey = GlobalKey<LeaveScreenState>();

  void openAttendance() {
    widget.app.selectedTab.value = 0;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      homeKey.currentState?.scrollToAttendance();
    });
  }

  void openLeaveForm() {
    widget.app.selectedTab.value = 2;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      leaveKey.currentState?.newLeave();
    });
  }

  void openNotifications() {
    Navigator.of(context).push<void>(MaterialPageRoute(builder: (_) => NotificationsScreen(api: widget.api)));
  }

  @override
  Widget build(BuildContext context) {
    final pages = [
      HomeScreen(
        key: homeKey,
        api: widget.api,
        onOpenTab: (index) => widget.app.selectedTab.value = index,
        onAddLeave: openLeaveForm,
        onOpenNotifications: openNotifications,
      ),
      HistoryScreen(api: widget.api),
      LeaveScreen(key: leaveKey, api: widget.api),
      ProfileScreen(api: widget.api, onLogout: widget.app.finishLogout),
    ];
    return Scaffold(
      body: Obx(
        () =>
            IndexedStack(index: widget.app.selectedTab.value, children: pages),
      ),
      bottomNavigationBar: Obx(
        () => CurvedNavBar(
          selectedIndex: widget.app.selectedTab.value,
          onSelect: (index) => widget.app.selectedTab.value = index,
          onAttend: openAttendance,
        ),
      ),
    );
  }
}
