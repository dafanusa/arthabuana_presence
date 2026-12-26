import '../core/abp_theme.dart';
import '../core/material_compat.dart';

class CurvedNavBar extends StatelessWidget {
  const CurvedNavBar({
    super.key,
    required this.selectedIndex,
    required this.onSelect,
    required this.onAttend,
  });

  final int selectedIndex;
  final ValueChanged<int> onSelect;
  final VoidCallback onAttend;

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.paddingOf(context).bottom;
    return SizedBox(
      height: 103 + bottomInset,
      child: Stack(
        alignment: Alignment.topCenter,
        children: [
          Positioned.fill(
            top: 15,
            child: ClipPath(
              clipper: _NavShape(),
              child: ColoredBox(
                color: AbpTheme.navy,
                child: Padding(
                  padding: EdgeInsets.only(top: 25, bottom: bottomInset + 8),
                  child: Row(
                    children: [
                      _item(0, Icons.home_rounded, 'Beranda'),
                      _item(1, Icons.calendar_month_rounded, 'Riwayat'),
                      const SizedBox(width: 76),
                      _item(2, Icons.description_rounded, 'Izin'),
                      _item(3, Icons.person_rounded, 'Profil'),
                    ],
                  ),
                ),
              ),
            ),
          ),
          Positioned(
            top: 0,
            child: Semantics(
              label: 'Buka absensi',
              button: true,
              child: Material(
                color: Colors.white,
                shape: const CircleBorder(),
                elevation: 8,
                child: Padding(
                  padding: const EdgeInsets.all(4),
                  child: Material(
                    color: AbpTheme.green,
                    shape: const CircleBorder(),
                    child: InkWell(
                      customBorder: const CircleBorder(),
                      onTap: onAttend,
                      child: const SizedBox(
                        width: 64,
                        height: 64,
                        child: Icon(
                          Icons.fingerprint_rounded,
                          color: Colors.white,
                          size: 32,
                        ),
                      ),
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

  Widget _item(int index, IconData icon, String label) => Expanded(
    child: Semantics(
      selected: selectedIndex == index,
      button: true,
      child: InkWell(
        onTap: () => onSelect(index),
        borderRadius: BorderRadius.circular(16),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            AnimatedContainer(
              duration: const Duration(milliseconds: 220),
              curve: Curves.easeOutCubic,
              padding: const EdgeInsets.all(5),
              decoration: BoxDecoration(
                color: selectedIndex == index
                    ? const Color(0x33FFFFFF)
                    : Colors.transparent,
                borderRadius: BorderRadius.circular(11),
              ),
              child: Icon(
                icon,
                size: 23,
                color: selectedIndex == index
                    ? Colors.white
                    : const Color(0xFFB7D2D1),
              ),
            ),
            const SizedBox(height: 2),
            Text(
              label,
              maxLines: 1,
              style: TextStyle(
                fontSize: 10,
                fontWeight: selectedIndex == index
                    ? FontWeight.w800
                    : FontWeight.w600,
                color: selectedIndex == index
                    ? Colors.white
                    : const Color(0xFFB7D2D1),
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

class _NavShape extends CustomClipper<Path> {
  @override
  Path getClip(Size size) {
    final center = size.width / 2;
    return Path()
      ..moveTo(0, 27)
      ..quadraticBezierTo(0, 0, 27, 0)
      ..lineTo(center - 48, 0)
      ..cubicTo(center - 39, 0, center - 40, 17, center - 30, 27)
      ..cubicTo(center - 15, 43, center + 15, 43, center + 30, 27)
      ..cubicTo(center + 40, 17, center + 39, 0, center + 48, 0)
      ..lineTo(size.width - 27, 0)
      ..quadraticBezierTo(size.width, 0, size.width, 27)
      ..lineTo(size.width, size.height)
      ..lineTo(0, size.height)
      ..close();
  }

  @override
  bool shouldReclip(covariant CustomClipper<Path> oldClipper) => false;
}
