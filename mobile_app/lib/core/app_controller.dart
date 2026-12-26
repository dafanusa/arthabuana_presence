import 'package:get/get.dart';

import 'abp_api.dart';

/// State shared by the login flow and the employee navigation shell.
class AppController extends GetxController {
  AppController(this.api) {
    api.onUnauthorized = () {
      if (!_restoring) loggedIn.value = false;
    };
  }

  final AbpApi api;
  final RxnBool loggedIn = RxnBool();
  final RxInt selectedTab = 0.obs;
  bool _restoring = true;

  Future<void> restore({Duration minimumSplash = Duration.zero}) async {
    _restoring = true;
    final delay = Future<void>.delayed(minimumSplash);
    try {
      final active = await api.restore();
      await delay;
      loggedIn.value = active;
    } catch (_) {
      await delay;
      loggedIn.value = false;
    } finally {
      _restoring = false;
    }
  }

  Future<void> login(String username, String password) async {
    await api.login(username, password);
    selectedTab.value = 0;
    loggedIn.value = true;
  }

  void finishLogout() {
    selectedTab.value = 0;
    loggedIn.value = false;
  }

  @override
  void onClose() {
    api.onUnauthorized = null;
    super.onClose();
  }
}
