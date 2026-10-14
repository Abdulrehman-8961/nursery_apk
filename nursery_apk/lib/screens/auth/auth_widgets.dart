import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';

/// Login/register layout: teal gradient hero with brand, white card overlapping it,
/// beige page with a small nursery illustration at the bottom.
class AuthLayout extends StatelessWidget {
  const AuthLayout({super.key, required this.title, required this.subtitle, required this.card, this.showBack = false});

  final String title;
  final String subtitle;
  final Widget card;
  final bool showBack;

  @override
  Widget build(BuildContext context) {
    final topPadding = MediaQuery.of(context).padding.top;
    return Scaffold(
      backgroundColor: AppColors.loginBg,
      body: SingleChildScrollView(
        child: Stack(
          children: [
            Container(
              height: 250 + topPadding,
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [AppColors.heroStart, AppColors.heroEnd],
                ),
                borderRadius: BorderRadius.vertical(bottom: Radius.circular(18)),
              ),
            ),
            Padding(
              padding: EdgeInsets.fromLTRB(20, topPadding + 18, 20, 0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      if (showBack)
                        IconButton(
                          padding: EdgeInsets.zero,
                          onPressed: () => Navigator.of(context).maybePop(),
                          icon: const Icon(Icons.arrow_back, color: Colors.white),
                        ),
                      const BrandMark(),
                    ],
                  ),
                  const SizedBox(height: 26),
                  Text(
                    title,
                    style: const TextStyle(color: Colors.white, fontSize: 30, fontWeight: FontWeight.w800, height: 1.1),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    subtitle,
                    style: TextStyle(color: Colors.white.withValues(alpha: 0.88), fontSize: 15, fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 18),
                  Container(
                    padding: const EdgeInsets.all(20),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      boxShadow: const [BoxShadow(color: Color(0x22000000), blurRadius: 18, offset: Offset(0, 8))],
                    ),
                    child: card,
                  ),
                  const SizedBox(height: 24),
                  const SizedBox(
                    height: 130,
                    width: double.infinity,
                    child: CustomPaint(painter: _NurseryIllustration()),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// "N" logo tile + "Nursery Flow / CARE PLATFORM".
class BrandMark extends StatelessWidget {
  const BrandMark({super.key, this.light = true});

  final bool light;

  @override
  Widget build(BuildContext context) {
    final fg = light ? Colors.white : AppColors.ink;
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 40,
          height: 40,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.16),
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: Colors.white.withValues(alpha: 0.25)),
          ),
          child: const Text(
            'N',
            style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18),
          ),
        ),
        const SizedBox(width: 10),
        Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Nursery Flow',
              style: TextStyle(color: fg, fontWeight: FontWeight.w800, fontSize: 16),
            ),
            Text(
              'CARE PLATFORM',
              style: TextStyle(color: fg.withValues(alpha: 0.75), fontWeight: FontWeight.w700, fontSize: 9, letterSpacing: 1.1),
            ),
          ],
        ),
      ],
    );
  }
}

class FieldLabel extends StatelessWidget {
  const FieldLabel(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 8),
    child: Text(
      text,
      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13, color: AppColors.ink),
    ),
  );
}

class AuthErrorBox extends StatelessWidget {
  const AuthErrorBox(this.message, {super.key});

  final String message;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(12),
    decoration: BoxDecoration(color: Tone.red.bg, borderRadius: BorderRadius.circular(10)),
    child: Row(
      children: [
        Icon(Icons.error_outline, color: Tone.red.fg, size: 20),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            message,
            style: TextStyle(color: Tone.red.fg, fontWeight: FontWeight.w600),
          ),
        ),
      ],
    ),
  );
}

/// Simple tree + envelope drawing echoing the reference login artwork.
class _NurseryIllustration extends CustomPainter {
  const _NurseryIllustration();

  @override
  void paint(Canvas canvas, Size size) {
    final trunk = Paint()..color = const Color(0xFF2F4F45);
    canvas.drawRect(Rect.fromLTWH(size.width * 0.18 - 2, size.height * 0.45, 4, size.height * 0.55), trunk);
    canvas.drawCircle(Offset(size.width * 0.18, size.height * 0.32), 26, Paint()..color = const Color(0xFF2EB37A));
    canvas.drawCircle(Offset(size.width * 0.12, size.height * 0.48), 18, Paint()..color = const Color(0xFF7FD3A6));
    canvas.drawCircle(Offset(size.width * 0.24, size.height * 0.5), 17, Paint()..color = const Color(0xFF9EDFB9));

    final envelope = RRect.fromRectAndRadius(Rect.fromLTWH(size.width * 0.6, size.height * 0.42, 70, 40), const Radius.circular(6));
    canvas.save();
    canvas.translate(size.width * 0.6 + 35, size.height * 0.42 + 20);
    canvas.rotate(-0.12);
    canvas.translate(-(size.width * 0.6 + 35), -(size.height * 0.42 + 20));
    canvas.drawRRect(envelope, Paint()..color = Colors.white);
    final lines = Paint()
      ..color = const Color(0xFFCBD5D1)
      ..strokeWidth = 2;
    canvas.drawLine(Offset(size.width * 0.6 + 14, size.height * 0.42 + 14), Offset(size.width * 0.6 + 56, size.height * 0.42 + 14), lines);
    canvas.drawLine(Offset(size.width * 0.6 + 14, size.height * 0.42 + 24), Offset(size.width * 0.6 + 46, size.height * 0.42 + 24), lines);
    canvas.restore();
    canvas.drawCircle(Offset(size.width * 0.58, size.height * 0.78), 14, Paint()..color = const Color(0xFFF07C9A));

    final ground = Paint()
      ..color = const Color(0xFFD9CFC0)
      ..strokeWidth = 2
      ..style = PaintingStyle.stroke;
    final path = Path()
      ..moveTo(size.width * 0.05, size.height - 4)
      ..quadraticBezierTo(size.width * 0.4, size.height - 18, size.width * 0.95, size.height - 6);
    canvas.drawPath(path, ground);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
