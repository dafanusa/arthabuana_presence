import 'dart:math';

import 'package:dio/dio.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:local_auth/local_auth.dart';
import 'package:flutter/services.dart';
import 'push_notification_service.dart';

class AbpApi {
  AbpApi({Dio? client, FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage() {
    _dio =
        client ??
        Dio(
          BaseOptions(
            baseUrl: const String.fromEnvironment(
              'API_BASE_URL',
              defaultValue: 'http://10.0.2.2:8000/api',
            ),
            connectTimeout: const Duration(seconds: 15),
            receiveTimeout: const Duration(seconds: 20),
            headers: {'Accept': 'application/json'},
          ),
        );
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          if (_token != null) {
            options.headers['Authorization'] = 'Bearer $_token';
          }
          handler.next(options);
        },
        onError: (error, handler) {
          if (error.response?.statusCode == 401 &&
              error.requestOptions.path != '/login') {
            clearLocalToken().then((_) => onUnauthorized?.call());
          }
          handler.next(error);
        },
      ),
    );
  }

  late final Dio _dio;
  final FlutterSecureStorage _storage;
  final LocalAuthentication _localAuth = LocalAuthentication();
  String? _token;
  void Function()? onUnauthorized;

  String? photoUrl(Map<String, dynamic>? profile) {
    final path = profile?['photo_path'];
    return path is String
        ? Uri.parse(_dio.options.baseUrl).resolve(path).toString()
        : null;
  }

  Future<bool> restore() async {
    _token = await _storage.read(key: 'abp_token');
    if (_token == null) return false;
    try {
      await get('/me');
      if (await _storage.read(key: 'abp_biometric_registered') != '1' ||
          !await _authenticateBiometric('Verifikasi untuk membuka MyABP')) {
        await clearLocalToken();
        return false;
      }
      // Re-register on every app start so existing sessions also receive push
      // notifications after Firebase is configured or a token is refreshed.
      await registerDeviceToken();
      return true;
    } catch (_) {
      await clearLocalToken();
      return false;
    }
  }

  Future<void> login(String username, String password) async {
    final deviceId = await _deviceId();
    final deviceName = await _deviceName();
    final data = await post('/login', {
      'username': username.trim(),
      'password': password,
      'device_name': deviceName,
      'device_id': deviceId,
    });
    _token = data['token'] as String;
    await _storage.write(key: 'abp_token', value: _token);
    try {
      await _ensureBiometricEnrollment();
      await registerDeviceToken();
    } catch (_) {
      try {
        await post('/logout', {});
      } catch (_) {}
      await clearLocalToken();
      rethrow;
    }
  }

  Future<String> _deviceName() async {
    try {
      final name = await const MethodChannel('abp_mobile/maps')
          .invokeMethod<String>('deviceInfo');
      if (name != null && name.trim().isNotEmpty) return name.trim();
    } on PlatformException catch (_) {}
    return 'Android';
  }

  Future<String> _deviceId() async {
    final existing = await _storage.read(key: 'abp_device_id');
    if (existing != null && existing.isNotEmpty) return existing;
    const alphabet = 'abcdefghijklmnopqrstuvwxyz0123456789';
    final random = Random.secure();
    final generated = List.generate(48, (_) => alphabet[random.nextInt(alphabet.length)]).join();
    await _storage.write(key: 'abp_device_id', value: generated);
    return generated;
  }

  Future<void> _ensureBiometricEnrollment() async {
    final registered = await _storage.read(key: 'abp_biometric_registered') == '1';
    final verified = await _authenticateBiometric(
      registered
          ? 'Verifikasi sidik jari untuk masuk ke MyABP'
          : 'Daftarkan sidik jari untuk keamanan absensi',
    );
    if (!verified) throw Exception('Verifikasi sidik jari dibatalkan.');
    if (!registered) {
      await _storage.write(key: 'abp_biometric_registered', value: '1');
    }
  }

  Future<bool> _authenticateBiometric(String reason) async {
    try {
      if (!await _localAuth.isDeviceSupported()) {
        throw Exception('Perangkat ini tidak mendukung sidik jari atau biometrik.');
      }
      return await _localAuth.authenticate(
        localizedReason: reason,
        options: const AuthenticationOptions(
          biometricOnly: true,
          stickyAuth: true,
          useErrorDialogs: true,
          sensitiveTransaction: true,
        ),
      );
    } on PlatformException catch (error) {
      throw Exception(error.message ?? 'Verifikasi sidik jari gagal.');
    }
  }

  Future<bool> verifyBiometricForAttendance() async {
    if (await _storage.read(key: 'abp_biometric_registered') != '1') {
      throw Exception('Sidik jari belum didaftarkan. Silakan keluar lalu login kembali.');
    }
    return _authenticateBiometric('Verifikasi sebelum mencatat absensi');
  }

  Future<String?> pushToken() => PushNotificationService.token();

  Future<void> registerDeviceToken() async {
    final token = await pushToken();
    if (token == null || token.isEmpty) return;
    try {
      await post('/device-tokens', {'token': token, 'platform': 'android'});
    } catch (_) {}
  }

  Future<void> logout() async {
    try {
      await post('/logout', {});
    } finally {
      await clearLocalToken();
    }
  }

  Future<void> clearLocalToken() async {
    _token = null;
    await _storage.delete(key: 'abp_token');
  }

  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, dynamic>? query,
  }) async {
    final response = await _dio.get<dynamic>(path, queryParameters: query);
    return Map<String, dynamic>.from(response.data as Map);
  }

  Future<Map<String, dynamic>> post(
    String path,
    Map<String, dynamic> body,
  ) async {
    final response = await _dio.post<dynamic>(path, data: body);
    return Map<String, dynamic>.from(response.data as Map);
  }

  Future<Map<String, dynamic>> submitLeave(
    Map<String, dynamic> data, {
    PlatformFile? attachment,
  }) async {
    final form = FormData.fromMap(data);
    if (attachment != null) {
      final length = await attachment.length();
      if (length == null || length > 5 * 1024 * 1024) {
        throw Exception('Lampiran harus berukuran maksimal 5 MB.');
      }
      form.files.add(
        MapEntry(
          'attachment',
          MultipartFile.fromStream(
            () => attachment.readAsByteStream(),
            length,
            filename: attachment.name,
          ),
        ),
      );
    }
    final response = await _dio.post<dynamic>('/leaves', data: form);
    return Map<String, dynamic>.from(response.data as Map);
  }

  Future<Map<String, dynamic>> updateProfile({
    required String name,
    required String email,
    required String phone,
    PlatformFile? photo,
  }) async {
    final form = FormData.fromMap({
      'name': name.trim(),
      'email': email.trim(),
      'phone': phone.trim(),
    });

    if (photo != null) {
      final length = await photo.length();
      if (length == null || length > 2 * 1024 * 1024) {
        throw Exception('Foto profil harus berukuran maksimal 2 MB.');
      }
      form.files.add(
        MapEntry(
          'photo',
          MultipartFile.fromStream(
            () => photo.readAsByteStream(),
            length,
            filename: photo.name,
          ),
        ),
      );
    }

    final response = await _dio.post<dynamic>('/profile', data: form);
    return Map<String, dynamic>.from(response.data as Map);
  }

  static String errorMessage(Object error) {
    if (error is DioException) {
      final statusCode = error.response?.statusCode;
      if (statusCode == 409) {
        return 'Akun ini sudah terdaftar di perangkat lain. Hubungi admin untuk mengganti perangkat login.';
      }
      if (statusCode == 500) {
        return 'Server sedang mengalami gangguan. Coba lagi beberapa saat; jika tetap muncul, hubungi admin.';
      }
      final data = error.response?.data;
      if (data is Map) {
        final errors = data['errors'];
        if (errors is Map && errors.isNotEmpty) {
          final first = errors.values.first;
          if (first is List && first.isNotEmpty) return first.first.toString();
        }
        if (data['message'] != null) return data['message'].toString();
      }
      if (error.type == DioExceptionType.connectionTimeout ||
          error.type == DioExceptionType.connectionError) {
        return 'Server belum dapat dihubungi. Periksa alamat API dan jaringan.';
      }
    }
    return error.toString();
  }
}
