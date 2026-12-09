import 'dart:async';

import 'package:flutter/widgets.dart';

import '../domain/competition.dart';

/// Rebuilds every second with the time left until [until] on the server clock.
/// Calls [onFinished] once when it reaches zero so the caller can revalidate.
class Countdown extends StatefulWidget {
  const Countdown({super.key, required this.clock, required this.until, required this.builder, this.onFinished});

  final ServerClock clock;
  final DateTime until;
  final Widget Function(Duration remaining) builder;
  final VoidCallback? onFinished;

  @override
  State<Countdown> createState() => _CountdownState();
}

class _CountdownState extends State<Countdown> {
  Timer? _timer;
  bool _finished = false;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) => _tick());
  }

  void _tick() {
    if (!mounted) return;
    setState(() {});
    if (!_finished && widget.clock.until(widget.until) == Duration.zero) {
      _finished = true;
      _timer?.cancel();
      widget.onFinished?.call();
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.builder(widget.clock.until(widget.until));
}
