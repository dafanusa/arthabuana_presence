import 'package:dio/dio.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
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
    final data = await post('/login', {
      'username': username.trim(),
      'password': password,
      'device_name': 'MyABP Android',
    });
    _token = data['token'] as String;
    await _storage.write(key: 'abp_token', value: _token);
    await registerDeviceToken();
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
