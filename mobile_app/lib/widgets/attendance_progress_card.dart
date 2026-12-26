import '../core/abp_theme.dart';
import '../core/material_compat.dart';

/// Shows the distribution of resolved attendance days in the current month.
class AttendanceProgressCard extends StatelessWidget {
  const AttendanceProgressCard({super.key, required this.month});

  final Map<String, dynamic> month;

  @override
  Widget build(BuildContext context) {
    final present = (month['present'] as num?)?.toInt() ?? 0;
    final leave = (month['leave'] as num?)?.toInt() ?? 0;
    final absent = (month['absent'] as num?)?.toInt() ?? 0;
    final late = (month['late'] as num?)?.toInt() ?? 0;
    final total = present + leave + absent;
    final onTime = (present - late).clamp(0, present).toInt();
    final attendanceRate = total > 0 ? present / total : 0.0;

    return Container(
      padding: const EdgeInsets.all(19),
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border.all(color: AbpTheme.border),
        borderRadius: BorderRadius.circular(19),
        boxShadow: const [
          BoxShadow(
            color: Color(0x0B183449),
            blurRadius: 22,
            offset: Offset(0, 8),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Progres kehadiran',
                      style: TextStyle(
                        color: AbpTheme.navy,
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 5),
                    Text(
                      total == 0
                          ? 'Belum ada status kehadiran bulan ini'
                          : 'Dari $total hari dengan status tercatat',
                      style: const TextStyle(
                        color: AbpTheme.secondary,
                        fontSize: 11,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              SizedBox(
                width: 74,
                height: 74,
                child: TweenAnimationBuilder<double>(
                  tween: Tween(begin: 0, end: attendanceRate),
                  duration: const Duration(milliseconds: 750),
                  curve: Curves.easeOutCubic,
                  builder: (context, value, child) => Stack(
                    alignment: Alignment.center,
                    children: [
                      SizedBox.expand(
                        child: CircularProgressIndicator(
                          value: value,
                          strokeWidth: 7,
                          backgroundColor: AbpTheme.paleGreen,
                          color: AbpTheme.green,
                        ),
                      ),
                      Text(
                        '${(attendanceRate * 100).round()}%',
                        style: const TextStyle(
                          color: AbpTheme.green,
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const Divider(height: 28, color: AbpTheme.border),
          _line('Hadir', present, total, AbpTheme.green),
          const SizedBox(height: 15),
          _line('Izin', leave, total, const Color(0xFF3267A7)),
          const SizedBox(height: 15),
          _line('Alpha', absent, total, const Color(0xFFB94B45)),
          if (present > 0) ...[
            const SizedBox(height: 15),
            _line('Tepat waktu', onTime, present, const Color(0xFFB88924)),
          ],
        ],
      ),
    );
  }

  Widget _line(String label, int value, int total, Color color) {
    final progress = total > 0 ? value / total : 0.0;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(
              child: Text(
                label,
                style: const TextStyle(
                  color: AbpTheme.text,
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
            Text(
              '$value / $total',
              style: const TextStyle(
                color: AbpTheme.secondary,
                fontSize: 11,
                fontWeight: FontWeight.w700,
              ),
            ),
          ],
        ),
        const SizedBox(height: 7),
        TweenAnimationBuilder<double>(
          tween: Tween(begin: 0, end: progress),
          duration: const Duration(milliseconds: 850),
          curve: Curves.easeOutCubic,
          builder: (context, animated, child) => LinearProgressIndicator(
            value: animated,
            minHeight: 10,
            borderRadius: BorderRadius.circular(99),
            backgroundColor: AbpTheme.background,
            color: color,
          ),
        ),
      ],
    );
  }
}
