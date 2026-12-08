import 'package:flutter/material.dart';
import '../utils/app_colors.dart';

class AppBackButton extends StatefulWidget {
  final VoidCallback? onPressed;
  final Color color;

  const AppBackButton({
    super.key,
    this.onPressed,
    this.color = Colors.white,
  });

  @override
  State<AppBackButton> createState() => _AppBackButtonState();
}

class _AppBackButtonState extends State<AppBackButton> {
  bool _isPressed = false;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTapDown: (_) => setState(() => _isPressed = true),
      onTapUp: (_) => setState(() => _isPressed = false),
      onTapCancel: () => setState(() => _isPressed = false),
      onTap: () {
        if (widget.onPressed != null) {
          widget.onPressed!();
        } else {
          if (Navigator.of(context).canPop()) {
            Navigator.of(context).pop();
          } else {
            Navigator.maybePop(context);
          }
        }
      },
      child: SizedBox(
        width: 48,
        height: 48,
        child: Center(
          child: AnimatedScale(
            scale: _isPressed ? 0.88 : 1.0,
            duration: const Duration(milliseconds: 120),
            curve: Curves.easeOutCubic,
            child: Container(
              height: 38,
              width: 38,
              decoration: BoxDecoration(
                color: widget.color == Colors.white
                    ? Colors.white.withValues(alpha: 0.18)
                    : AppColors.primary.withValues(alpha: 0.12),
                shape: BoxShape.circle,
                border: Border.all(
                  color: widget.color == Colors.white
                      ? Colors.white.withValues(alpha: 0.28)
                      : AppColors.primary.withValues(alpha: 0.25),
                  width: 1.2,
                ),
                boxShadow: _isPressed
                    ? []
                    : [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.08),
                          blurRadius: 4,
                          offset: const Offset(0, 2),
                        ),
                      ],
              ),
              child: Icon(
                Icons.arrow_back_ios_new_rounded,
                size: 17,
                color: widget.color,
              ),
            ),
          ),
        ),
      ),
    );
  }
}
