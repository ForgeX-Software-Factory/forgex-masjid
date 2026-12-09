import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/providers.dart';
import '../../../core/auth/auth_repository.dart';
import '../../../l10n/app_localizations.dart';

class SignInScreen extends ConsumerStatefulWidget {
  const SignInScreen({super.key});

  @override
  ConsumerState<SignInScreen> createState() => _SignInScreenState();
}

class _SignInScreenState extends ConsumerState<SignInScreen> {
  final _formKey = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _signUp = false;
  bool _busy = false;
  String? _message;
  bool _messageIsError = false;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    final l10n = AppLocalizations.of(context);
    final auth = ref.read(authRepositoryProvider);
    setState(() {
      _busy = true;
      _message = null;
    });

    try {
      if (_signUp) {
        final needsConfirmation = await auth.signUp(email: _email.text.trim(), password: _password.text);
        if (needsConfirmation) {
          setState(() {
            _message = l10n.confirmEmail;
            _messageIsError = false;
            _signUp = false;
          });
          return;
        }
      } else {
        await auth.signIn(email: _email.text.trim(), password: _password.text);
      }
      if (mounted) context.canPop() ? context.pop() : context.go('/');
    } on AuthFailure {
      setState(() {
        _message = _signUp ? l10n.signUpFailed : l10n.signInFailed;
        _messageIsError = true;
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final colors = Theme.of(context).colorScheme;

    return Scaffold(
      appBar: AppBar(title: Text(_signUp ? l10n.signUp : l10n.signIn)),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(24),
          children: [
            if (_message != null) ...[
              Semantics(
                liveRegion: true,
                child: Text(_message!, style: TextStyle(color: _messageIsError ? colors.error : colors.primary)),
              ),
              const SizedBox(height: 16),
            ],
            TextFormField(
              controller: _email,
              decoration: InputDecoration(labelText: l10n.email),
              keyboardType: TextInputType.emailAddress,
              textDirection: TextDirection.ltr,
              autofillHints: const [AutofillHints.email],
              validator: (value) => (value == null || value.trim().isEmpty) ? l10n.fieldRequired : null,
            ),
            const SizedBox(height: 16),
            TextFormField(
              controller: _password,
              decoration: InputDecoration(labelText: l10n.password),
              obscureText: true,
              textDirection: TextDirection.ltr,
              autofillHints: [_signUp ? AutofillHints.newPassword : AutofillHints.password],
              validator: (value) {
                if (value == null || value.isEmpty) return l10n.fieldRequired;
                if (_signUp && value.length < 8) return l10n.passwordTooShort;
                return null;
              },
            ),
            const SizedBox(height: 24),
            FilledButton(onPressed: _busy ? null : _submit, child: Text(_signUp ? l10n.signUp : l10n.signIn)),
            TextButton(
              onPressed: _busy ? null : () => setState(() => _signUp = !_signUp),
              child: Text(_signUp ? l10n.haveAccount : l10n.noAccount),
            ),
          ],
        ),
      ),
    );
  }
}
