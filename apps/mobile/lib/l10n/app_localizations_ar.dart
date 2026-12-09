// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appTitle => 'ForgeX مسجد';

  @override
  String get tabMosques => 'المساجد';

  @override
  String get tabFollowing => 'متابَعة';

  @override
  String get tabProfile => 'حسابي';

  @override
  String get searchHint => 'ابحث عن مسجد بالاسم';

  @override
  String get loading => 'جارٍ التحميل…';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get loadMore => 'عرض المزيد';

  @override
  String get noMosques => 'لا توجد مساجد مطابقة.';

  @override
  String get noFollowed => 'لم تتابع أي مسجد بعد.';

  @override
  String get noFollowedHint => 'ابحث عن مسجدك من تبويب المساجد ثم اضغط «متابعة».';

  @override
  String get signInToFollow => 'سجّل الدخول لمتابعة المساجد.';

  @override
  String get follow => 'متابعة';

  @override
  String get following => 'تتابعه';

  @override
  String get unfollow => 'إلغاء المتابعة';

  @override
  String get address => 'العنوان';

  @override
  String get phone => 'هاتف التواصل';

  @override
  String get timezone => 'المنطقة الزمنية';

  @override
  String get shareLink => 'رابط المسجد';

  @override
  String get copied => 'تم النسخ';

  @override
  String get copy => 'نسخ';

  @override
  String get signIn => 'تسجيل الدخول';

  @override
  String get signUp => 'إنشاء حساب';

  @override
  String get email => 'البريد الإلكتروني';

  @override
  String get password => 'كلمة المرور';

  @override
  String get passwordTooShort => 'كلمة المرور قصيرة جدًا';

  @override
  String get fieldRequired => 'هذا الحقل مطلوب';

  @override
  String get haveAccount => 'لديك حساب؟ سجّل الدخول';

  @override
  String get noAccount => 'ليس لديك حساب؟ أنشئ حسابًا';

  @override
  String get signInFailed => 'تعذّر تسجيل الدخول. تحقق من البيانات وحاول مجددًا.';

  @override
  String get signUpFailed => 'تعذّر إنشاء الحساب. حاول مجددًا.';

  @override
  String get confirmEmail => 'أرسلنا رسالة تأكيد إلى بريدك. أكّد الحساب ثم سجّل الدخول.';

  @override
  String get signOut => 'تسجيل الخروج';

  @override
  String get accountId => 'رقم حسابك';

  @override
  String get accountIdHint => 'إن كنت من طاقم مسجد، شارك هذا الرقم مع مدير المسجد ليضيفك.';

  @override
  String get errorNetwork => 'تعذّر الاتصال بالخادم. تحقق من الاتصال وحاول مجددًا.';

  @override
  String get errorNotFound => 'المسجد غير موجود أو غير متاح.';

  @override
  String get errorUnauthenticated => 'انتهت الجلسة. يرجى تسجيل الدخول مجددًا.';

  @override
  String get errorForbidden => 'ليست لديك صلاحية لهذا الإجراء.';

  @override
  String get errorRateLimited => 'طلبات كثيرة. انتظر قليلًا ثم حاول مجددًا.';

  @override
  String get errorGeneric => 'حدث خطأ غير متوقع.';

  @override
  String configMissing(String names) {
    return 'إعدادات التطبيق غير مكتملة: $names';
  }
}
