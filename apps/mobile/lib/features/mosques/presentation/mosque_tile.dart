import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../domain/mosque.dart';

class MosqueTile extends StatelessWidget {
  const MosqueTile({super.key, required this.mosque});

  final Mosque mosque;

  @override
  Widget build(BuildContext context) {
    final subtitle = [mosque.city, mosque.addressText].whereType<String>().where((s) => s.isNotEmpty).join(' · ');
    return ListTile(
      leading: const CircleAvatar(child: Icon(Icons.mosque)),
      title: Text(mosque.name),
      subtitle: subtitle.isEmpty ? null : Text(subtitle, maxLines: 1, overflow: TextOverflow.ellipsis),
      trailing: const Icon(Icons.chevron_right),
      onTap: () => context.push('/mosques/${mosque.slug}'),
    );
  }
}
