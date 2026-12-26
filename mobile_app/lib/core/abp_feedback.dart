import 'abp_theme.dart';
import 'material_compat.dart';

void showAbpFeedback(BuildContext context, String message, {bool success = true}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(
      behavior: SnackBarBehavior.floating,
      margin: const EdgeInsets.fromLTRB(16, 0, 16, 18),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      backgroundColor: success ? AbpTheme.navy : const Color(0xFFB42318),
      duration: const Duration(seconds: 3),
      content: Row(children: [
        Icon(success ? Icons.check_circle_rounded : Icons.error_rounded, color: success ? const Color(0xFF8DE3C7) : Colors.white),
        const SizedBox(width: 10),
        Expanded(child: Text(message, style: const TextStyle(fontWeight: FontWeight.w600, height: 1.25))),
      ]),
    ));
}
