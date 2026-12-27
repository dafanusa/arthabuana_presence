import 'package:flutter/services.dart';
import 'package:flutter_map/flutter_map.dart' as fm;
import 'package:geolocator/geolocator.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';
import 'package:latlong2/latlong.dart' as ll;
import 'package:url_launcher/url_launcher.dart';

import '../core/abp_theme.dart';
import '../core/material_compat.dart';

class OfficeLocationCard extends StatefulWidget {
  const OfficeLocationCard({
    super.key,
    required this.office,
    required this.position,
    required this.distance,
    required this.radius,
    required this.inRadius,
    required this.gpsError,
    required this.onRefreshLocation,
  });

  final Map<String, dynamic> office;
  final Position? position;
  final double? distance;
  final double? radius;
  final bool inRadius;
  final String? gpsError;
  final VoidCallback onRefreshLocation;

  static Uri directionsUri(double latitude, double longitude) =>
      Uri.https('www.google.com', '/maps/dir/', {
        'api': '1',
        'destination': '$latitude,$longitude',
        'travelmode': 'driving',
      });

  @override
  State<OfficeLocationCard> createState() => _OfficeLocationCardState();
}

class _OfficeLocationCardState extends State<OfficeLocationCard> {
  static const _mapsChannel = MethodChannel('abp_mobile/maps');
  late final Future<bool> _mapConfigured = _isMapConfigured();

  Future<bool> _isMapConfigured() async {
    try {
      return await _mapsChannel.invokeMethod<bool>('isConfigured') ?? false;
    } on PlatformException {
      return false;
    } on MissingPluginException {
      return false;
    }
  }

  Future<void> _openDirections(LatLng destination) async {
    try {
      final opened = await launchUrl(
        OfficeLocationCard.directionsUri(
          destination.latitude,
          destination.longitude,
        ),
        mode: LaunchMode.externalApplication,
      );
      if (!opened && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Google Maps tidak dapat dibuka.')),
        );
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Google Maps tidak dapat dibuka.')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final destination = _officePoint(widget.office);
    final officeName = widget.office['name']?.toString() ?? 'Lokasi kerja';
    final radius = widget.radius;
    final position = widget.position;
    final status =
        widget.gpsError ??
        (widget.distance == null
            ? 'Perbarui GPS untuk melihat jarak Anda ke lokasi absen.'
            : '${widget.distance!.round()} m dari lokasi absen · '
                  '${widget.inRadius ? 'dalam radius' : 'di luar radius atau akurasi rendah'}');

    return Container(
      padding: const EdgeInsets.all(17),
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border.all(color: AbpTheme.border),
        borderRadius: BorderRadius.circular(20),
        boxShadow: const [
          BoxShadow(
            color: Color(0x0B183449),
            blurRadius: 22,
            offset: Offset(0, 8),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: AbpTheme.paleGreen,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  Icons.location_on_rounded,
                  color: AbpTheme.green,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      officeName,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: AbpTheme.navy,
                      ),
                    ),
                    Text(
                      destination == null
                          ? 'Titik lokasi absen belum tersedia'
                          : 'Radius lokasi ${radius?.round() ?? 0} m',
                      style: const TextStyle(
                        fontSize: 12,
                        color: AbpTheme.secondary,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 15),
          ClipRRect(
            borderRadius: BorderRadius.circular(15),
            child: SizedBox(
              height: 215,
              child: destination == null
                  ? _mapPlaceholder(
                      Icons.location_off_outlined,
                      'Lokasi kerja belum ditetapkan untuk akun ini.',
                    )
                  : FutureBuilder<bool>(
                      future: _mapConfigured,
                      builder: (context, snapshot) => snapshot.data == true
                          ? GoogleMap(
                              key: ValueKey(
                                'office-map-${destination.latitude}-${destination.longitude}',
                              ),
                              initialCameraPosition: CameraPosition(
                                target: destination,
                                zoom: 16,
                              ),
                              markers: {
                                Marker(
                                  markerId: const MarkerId('office'),
                                  position: destination,
                                  infoWindow: InfoWindow(title: officeName),
                                ),
                                if (position != null)
                                  Marker(
                                    markerId: const MarkerId('employee'),
                                    position: LatLng(
                                      position.latitude,
                                      position.longitude,
                                    ),
                                    icon: BitmapDescriptor.defaultMarkerWithHue(
                                      BitmapDescriptor.hueAzure,
                                    ),
                                    infoWindow: const InfoWindow(
                                      title: 'Lokasi Anda',
                                    ),
                                  ),
                              },
                              circles: {
                                if (radius != null && radius > 0)
                                  Circle(
                                    circleId: const CircleId('office-radius'),
                                    center: destination,
                                    radius: radius,
                                    fillColor: AbpTheme.green.withValues(
                                      alpha: .12,
                                    ),
                                    strokeColor: AbpTheme.green,
                                    strokeWidth: 2,
                                  ),
                              },
                              mapToolbarEnabled: false,
                              myLocationButtonEnabled: false,
                              zoomControlsEnabled: false,
                              scrollGesturesEnabled: false,
                              rotateGesturesEnabled: false,
                              tiltGesturesEnabled: false,
                            )
                          : _openStreetMap(destination, radius, position),
                    ),
            ),
          ),
          if (destination != null) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                Icon(
                  widget.inRadius
                      ? Icons.check_circle_rounded
                      : Icons.my_location_rounded,
                  size: 18,
                  color: widget.inRadius ? AbpTheme.green : AbpTheme.secondary,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    status,
                    style: const TextStyle(fontSize: 12, color: AbpTheme.text),
                  ),
                ),
                IconButton(
                  onPressed: widget.onRefreshLocation,
                  tooltip: 'Perbarui GPS',
                  icon: const Icon(
                    Icons.refresh_rounded,
                    color: AbpTheme.green,
                  ),
                ),
              ],
            ),
          ],
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: destination == null
                ? null
                : () => _openDirections(destination),
            icon: const Icon(Icons.directions_rounded, size: 20),
            label: const Text('Buka petunjuk arah di Google Maps'),
          ),
        ],
      ),
    );
  }

  static LatLng? _officePoint(Map<String, dynamic> office) {
    final latitude = office['latitude'];
    final longitude = office['longitude'];
    if (latitude is! num || longitude is! num) return null;
    final lat = latitude.toDouble();
    final lon = longitude.toDouble();
    if (!lat.isFinite ||
        !lon.isFinite ||
        lat < -90 ||
        lat > 90 ||
        lon < -180 ||
        lon > 180) {
      return null;
    }
    return LatLng(lat, lon);
  }

  Widget _openStreetMap(
    LatLng destination,
    double? radius,
    Position? position,
  ) {
    final officePoint = ll.LatLng(destination.latitude, destination.longitude);
    return Stack(
      children: [
        fm.FlutterMap(
          key: ValueKey(
            'preview-${destination.latitude}-${destination.longitude}',
          ),
          options: fm.MapOptions(
            initialCenter: officePoint,
            initialZoom: 16,
            interactionOptions: const fm.InteractionOptions(
              flags:
                  fm.InteractiveFlag.pinchZoom |
                  fm.InteractiveFlag.doubleTapZoom,
            ),
          ),
          children: [
            fm.TileLayer(
              urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
              userAgentPackageName: 'com.arthabuanaprimacoal.abp_mobile',
            ),
            if (radius != null && radius > 0)
              fm.CircleLayer(
                circles: [
                  fm.CircleMarker(
                    point: officePoint,
                    radius: radius,
                    useRadiusInMeter: true,
                    color: AbpTheme.green.withValues(alpha: .15),
                    borderColor: AbpTheme.green,
                    borderStrokeWidth: 2,
                  ),
                ],
              ),
            fm.MarkerLayer(
              markers: [
                fm.Marker(
                  point: officePoint,
                  width: 42,
                  height: 42,
                  child: const Icon(
                    Icons.location_on_rounded,
                    color: AbpTheme.green,
                    size: 42,
                    shadows: [Shadow(color: Colors.white, blurRadius: 5)],
                  ),
                ),
                if (position != null)
                  fm.Marker(
                    point: ll.LatLng(position.latitude, position.longitude),
                    width: 24,
                    height: 24,
                    child: Container(
                      decoration: BoxDecoration(
                        color: const Color(0xFF3267A7),
                        shape: BoxShape.circle,
                        border: Border.all(color: Colors.white, width: 3),
                      ),
                    ),
                  ),
              ],
            ),
          ],
        ),
        Positioned(
          right: 4,
          bottom: 4,
          left: 4,
          child: Align(
            alignment: Alignment.bottomRight,
            child: GestureDetector(
              onTap: () => launchUrl(
                Uri.parse('https://www.openstreetmap.org/copyright'),
                mode: LaunchMode.externalApplication,
              ),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 3),
                color: const Color(0xEFFFFFFF),
                child: const Text(
                  '© OpenStreetMap contributors',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(color: AbpTheme.navy, fontSize: 10),
                ),
              ),
            ),
          ),
        ),
        Positioned(
          top: 10,
          left: 10,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              boxShadow: const [
                BoxShadow(color: Color(0x22000000), blurRadius: 8),
              ],
            ),
            child: const Text(
              'Peta lokasi kerja',
              style: TextStyle(
                color: AbpTheme.navy,
                fontSize: 11,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _mapPlaceholder(IconData icon, String message) => Container(
    color: AbpTheme.paleGreen,
    child: Stack(
      alignment: Alignment.center,
      children: [
        Positioned(
          top: -75,
          right: -30,
          child: Container(
            width: 230,
            height: 230,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              border: Border.all(color: const Color(0x3F087F6B), width: 2),
            ),
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 28),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, color: AbpTheme.green, size: 34),
              const SizedBox(height: 10),
              Text(
                message,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  color: AbpTheme.navy,
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
        ),
      ],
    ),
  );
}
