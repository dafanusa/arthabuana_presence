import 'package:geolocator/geolocator.dart';
import 'package:permission_handler/permission_handler.dart';

class AbpLocation {
  static Future<Position> current() async {
    if (!await Geolocator.isLocationServiceEnabled()) {
      throw Exception('Aktifkan layanan lokasi pada perangkat.');
    }
    final permission = await Permission.locationWhenInUse.request();
    if (!permission.isGranted) {
      throw Exception('Izin lokasi diperlukan untuk absensi.');
    }
    final position = await Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.best,
        timeLimit: Duration(seconds: 20),
      ),
    );
    if (position.isMocked) {
      throw Exception('Lokasi simulasi terdeteksi. Gunakan GPS perangkat.');
    }
    return position;
  }

  static double distanceMeters(Position position, Map<String, dynamic> office) {
    return Geolocator.distanceBetween(
      position.latitude,
      position.longitude,
      (office['latitude'] as num).toDouble(),
      (office['longitude'] as num).toDouble(),
    );
  }

  static Map<String, dynamic> payload(Position position) => {
    'latitude': position.latitude,
    'longitude': position.longitude,
    'accuracy_m': position.accuracy,
    'is_mocked': position.isMocked,
  };
}
